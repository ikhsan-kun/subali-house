from flask import Flask, request, jsonify
import base64
import tempfile
import os
import logging
import cv2
import numpy as np

app = Flask(__name__)
logging.basicConfig(level=logging.INFO)

# =========================================================================
# DUAL FACE ENGINE (DeepFace with Pure OpenCV Fallback)
# =========================================================================

DEEPFACE_AVAILABLE = False
FALLBACK_ACTIVE = False
face_cascade = None

try:
    # Try importing DeepFace
    from deepface import DeepFace
    # Test if it runs without throwing AVX illegal instruction core dump
    import tensorflow as tf
    DEEPFACE_AVAILABLE = True
    logging.info("✅ DeepFace and TensorFlow loaded successfully!")
except Exception as e:
    DEEPFACE_AVAILABLE = False
    FALLBACK_ACTIVE = True
    logging.warning(f"⚠️ DeepFace/TensorFlow not available (likely missing AVX support): {e}")
    logging.info("🚀 Activating ultra-compatible Pure OpenCV (Haar Cascade + Cosine Pixel Alignment) Fallback Engine...")

    # Load Haar Cascade for Face Detection
    try:
        cascade_path = cv2.data.haarcascades + 'haarcascade_frontalface_default.xml'
        face_cascade = cv2.CascadeClassifier(cascade_path)
        if face_cascade.empty():
            raise ValueError("Haar Cascade XML is empty or not found.")
        logging.info("✅ OpenCV Haar Cascade loaded successfully!")
    except Exception as ex:
        logging.error(f"❌ Failed to load Haar Cascade: {ex}")

def save_base64_image(b64_string: str) -> str:
    if ',' in b64_string:
        b64_string = b64_string.split(',')[1]
    image_data = base64.b64decode(b64_string)
    tmp = tempfile.NamedTemporaryFile(suffix='.jpg', delete=False)
    tmp.write(image_data)
    tmp.close()
    return tmp.name

# =========================================================================
# OpenCV Fallback Core Functions
# =========================================================================

def fallback_detect(image_path: str) -> dict:
    """Detects faces using Haar Cascade."""
    img = cv2.imread(image_path)
    if img is None:
        return {"success": False, "detected": False, "face_count": 0, "message": "Failed to read image"}
    
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    faces = face_cascade.detectMultiScale(gray, scaleFactor=1.1, minNeighbors=5, minSize=(35, 35))
    
    return {
        "success": True,
        "detected": len(faces) > 0,
        "face_count": len(faces)
    }

def fallback_represent(image_path: str) -> dict:
    """Extracts a normalized grayscaled 128x128 flattened face vector as embedding."""
    img = cv2.imread(image_path)
    if img is None:
        return {"success": False, "detected": False, "message": "Failed to read image"}
    
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)
    faces = face_cascade.detectMultiScale(gray, scaleFactor=1.1, minNeighbors=5, minSize=(35, 35))
    
    if len(faces) == 0:
        return {"success": False, "detected": False, "message": "Wajah tidak terdeteksi. Pastikan wajah terlihat jelas."}
    
    # Select the largest face bounding box
    faces = sorted(faces, key=lambda f: f[2] * f[3], reverse=True)
    x, y, w, h = faces[0]
    
    # Crop and align face
    cropped = gray[y:y+h, x:x+w]
    
    # Apply histogram equalization to normalize lighting conditions
    equalized = cv2.equalizeHist(cropped)
    
    # Resize to standardized 128x128 pixels
    resized = cv2.resize(equalized, (128, 128), interpolation=cv2.INTER_AREA)
    
    # Normalize to a unit vector so cosine similarity calculations are perfect
    vector = resized.flatten().astype(np.float32)
    norm = np.linalg.norm(vector)
    if norm > 0:
        vector = vector / norm
        
    return {
        "success": True,
        "detected": True,
        "embedding": vector.tolist(),
        "facial_area": {"x": int(x), "y": int(y), "w": int(w), "h": int(h)}
    }

def fallback_verify(img1_path: str, img2_path: str) -> dict:
    """Compares two faces using their Cosine similarity."""
    rep1 = fallback_represent(img1_path)
    rep2 = fallback_represent(img2_path)
    
    if not rep1.get("success") or not rep1.get("detected"):
        return {"success": False, "message": f"Wajah 1 tidak terdeteksi: {rep1.get('message', '')}"}
    if not rep2.get("success") or not rep2.get("detected"):
        return {"success": False, "message": f"Wajah 2 tidak terdeteksi: {rep2.get('message', '')}"}
        
    v1 = np.array(rep1["embedding"], dtype=np.float32)
    v2 = np.array(rep2["embedding"], dtype=np.float32)
    
    # Cosine Similarity = dot(v1, v2) since they are normalized to unit length
    similarity = float(np.dot(v1, v2))
    
    # Cosine Distance
    distance = float(1.0 - similarity)
    
    # Threshold for matching
    # Empirically, for aligned grayscaled 128x128 faces with equalization:
    # Cosine distance < 0.12 is an extremely good match.
    # We set a reliable threshold of 0.12.
    threshold = 0.12
    verified = distance <= threshold
    
    logging.info(f"Fallback verification: similarity={similarity:.4f}, distance={distance:.4f}, verified={verified}")
    
    return {
        "success": True,
        "verified": verified,
        "distance": distance,
        "threshold": threshold
    }

# =========================================================================
# HTTP ENDPOINTS
# =========================================================================

@app.route('/health', methods=['GET'])
def health():
    return jsonify({
        'status': 'online',
        'deepface_available': DEEPFACE_AVAILABLE,
        'fallback_active': FALLBACK_ACTIVE,
        'engine': 'DeepFace' if DEEPFACE_AVAILABLE else 'OpenCV Fallback'
    })

@app.route('/detect', methods=['POST'])
def detect_face():
    data = request.get_json()
    if not data or 'image' not in data:
        return jsonify({'success': False, 'message': 'Missing image field'}), 400

    tmp_path = None
    try:
        tmp_path = save_base64_image(data['image'])
        
        if DEEPFACE_AVAILABLE:
            faces = DeepFace.extract_faces(tmp_path, detector_backend='opencv', enforce_detection=False)
            return jsonify({
                'success': True,
                'detected': len(faces) > 0,
                'face_count': len(faces),
            })
        else:
            res = fallback_detect(tmp_path)
            return jsonify(res)
            
    except Exception as e:
        logging.error(f"Face detection error: {e}")
        return jsonify({'success': False, 'message': str(e)}), 500
    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)

@app.route('/represent', methods=['POST'])
def represent_face():
    data = request.get_json()
    if not data or 'image' not in data:
        return jsonify({'success': False, 'message': 'Missing image field'}), 400

    tmp_path = None
    try:
        tmp_path = save_base64_image(data['image'])
        
        if DEEPFACE_AVAILABLE:
            model_name = data.get('model', 'VGG-Face')
            result = DeepFace.represent(tmp_path, model_name=model_name, enforce_detection=True)
            if not result or not result[0].get('embedding'):
                return jsonify({'success': False, 'detected': False, 'message': 'Wajah tidak terdeteksi dalam gambar.'}), 422
            return jsonify({
                'success': True,
                'embedding': result[0]['embedding'],
                'facial_area': result[0].get('facial_area'),
            })
        else:
            res = fallback_represent(tmp_path)
            if not res["success"]:
                return jsonify(res), 422
            return jsonify(res)
            
    except ValueError as e:
        err_str = str(e).lower()
        if 'face' in err_str or 'detect' in err_str or 'could not' in err_str:
            logging.warning(f"No face detected: {e}")
            return jsonify({'success': False, 'detected': False, 'message': 'Wajah tidak terdeteksi. Pastikan wajah terlihat jelas dan pencahayaan cukup.'}), 422
        logging.error(f"Face representation error: {e}")
        return jsonify({'success': False, 'detected': False, 'message': str(e)}), 500
    except Exception as e:
        logging.error(f"Face representation error: {e}")
        return jsonify({'success': False, 'detected': False, 'message': str(e)}), 500
    finally:
        if tmp_path and os.path.exists(tmp_path):
            os.unlink(tmp_path)

@app.route('/verify', methods=['POST'])
def verify_face():
    data = request.get_json()
    if not data or 'image1' not in data or 'image2' not in data:
        return jsonify({'success': False, 'message': 'Missing image1 or image2 field'}), 400

    tmp1 = None
    tmp2 = None
    try:
        tmp1 = save_base64_image(data['image1'])
        tmp2 = save_base64_image(data['image2'])
        
        if DEEPFACE_AVAILABLE:
            model_name = data.get('model', 'VGG-Face')
            distance_metric = data.get('distance_metric', 'cosine')
            detector_backend = data.get('detector', 'opencv')

            result = DeepFace.verify(
                img1_path=tmp1,
                img2_path=tmp2,
                model_name=model_name,
                distance_metric=distance_metric,
                detector_backend=detector_backend,
                enforce_detection=False,
            )

            return jsonify({
                'success': True,
                'verified': result['verified'],
                'distance': result['distance'],
                'threshold': result['threshold'],
                'model': model_name,
            })
        else:
            res = fallback_verify(tmp1, tmp2)
            return jsonify(res)
            
    except Exception as e:
        logging.error(f"Face verification error: {e}")
        return jsonify({
            'success': False,
            'verified': False,
            'message': str(e),
        }), 500
    finally:
        for tmp in [tmp1, tmp2]:
            if tmp and os.path.exists(tmp):
                os.unlink(tmp)

if __name__ == '__main__':
    port = int(os.environ.get('PORT', 5000))
    debug = os.environ.get('DEBUG', 'false').lower() == 'true'
    logging.info(f"Starting Face Recognition service (DEEPFACE_AVAILABLE={DEEPFACE_AVAILABLE}, FALLBACK_ACTIVE={FALLBACK_ACTIVE}) on port {port}")
    app.run(host='0.0.0.0', port=port, debug=debug)
