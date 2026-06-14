#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <WebServer.h>
#include <ArduinoJson.h>
#include <SPI.h>
#include <MFRC522.h>
#include <Wire.h>
#include <LiquidCrystal_I2C.h>
#include <FirebaseESP32.h>

const char* WIFI_SSID       = "SUBALI HOUSE";
const char* WIFI_PASSWORD   = "subalihouse123";
const char* SERVER_BASE_URL = "https://subali-house.openhostyee.web.id";
const char* DEVICE_ID       = "esp32-door-001";

// Firebase RTDB Configuration
#define FIREBASE_HOST "subali-house-default-rtdb.asia-southeast1.firebasedatabase.app"
#define FIREBASE_AUTH "SECRET_KEY_DATABASE_ANDA"

FirebaseData firebaseStream;
FirebaseConfig fbConfig;
FirebaseAuth fbAuth;

const int LOCAL_SERVER_PORT = 80;

const String KAMAR_1_ID = "Kamar 1";
const String KAMAR_2_ID = "Kamar 2";

const String KAMAR_1_CARD_UID = "950D0207";
const String KAMAR_2_CARD_UID = "CCFB4503";

const unsigned long SOLENOID_OPEN_DURATION = 5000;
const unsigned long HEARTBEAT_INTERVAL     = 30000;
const unsigned long RFID_DEBOUNCE          = 2000;

#define RFID_RST  16
#define RFID_SS   19
#define SPI_MISO  17
#define SPI_MOSI   5
#define SPI_SCK   18

#define LCD_SDA   22
#define LCD_SCL   23
#define LCD_ADDR  0x27

#define RELAY_SOL1  21
#define RELAY_SOL2   4

#define BTN_SOL1    32
#define BTN_SOL2    33

#define BUZZER      27

MFRC522 rfid(RFID_SS, RFID_RST);
LiquidCrystal_I2C lcd(LCD_ADDR, 16, 2);
WebServer localServer(LOCAL_SERVER_PORT);

bool sol1Open = false;
bool sol2Open = false;
unsigned long sol1OpenedAt = 0;
unsigned long sol2OpenedAt = 0;

bool wifiOk = false;
unsigned long lastHeartbeat = 0;
String lastUID = "";
unsigned long lastUIDTime = 0;

bool btn1Prev = HIGH;
bool btn2Prev = HIGH;
bool checkRoomAccess(String roomId);

unsigned long lastLcdChange = 0;
bool lcdWelcomeMode = false;

void setupFirebase();
void handleFirebaseStream();

// ─── Idle LCD alternates antara dua pesan ───────────────────────────────────
void updateIdleLCD() {
  if (sol1Open || sol2Open) return;

  if (millis() - lastLcdChange >= 5000) {
    lastLcdChange = millis();

    if (lcdWelcomeMode) {
      lcdShow("SELAMAT DATANG", "DI SUBALI HOUSE");
    } else {
      lcdShow("Tap Kartu RFID", "Scan Wajah di HP");  // teks diperbarui
    }

    lcdWelcomeMode = !lcdWelcomeMode;
  }
}

void setup() {
  Serial.begin(115200);
  Serial.println(F("SELAMAT DATANG DI SUBALI HOUSE"));

  pinMode(RELAY_SOL1, OUTPUT);
  pinMode(RELAY_SOL2, OUTPUT);
  pinMode(BUZZER, OUTPUT);

  lockSolenoid1();
  lockSolenoid2();
  digitalWrite(BUZZER, LOW);

  pinMode(BTN_SOL1, INPUT_PULLUP);
  pinMode(BTN_SOL2, INPUT_PULLUP);

  Wire.begin(LCD_SDA, LCD_SCL);
  lcd.init();
  lcd.backlight();
  lcdShow("SELAMAT DATANG", "DI SUBALI HOUSE");
  lastLcdChange = millis();

  SPI.begin(SPI_SCK, SPI_MISO, SPI_MOSI, RFID_SS);
  rfid.PCD_Init();
  rfid.PCD_SetAntennaGain(rfid.RxGain_max);
  Serial.println(F("[RFID] RC522 OK"));

  byte v = rfid.PCD_ReadRegister(rfid.VersionReg);
  Serial.printf("[RFID] Versi firmware RC522: 0x%02X%s\n",
                v, (v == 0x91 || v == 0x92) ? " (OK)" : " (Cek wiring!)");

  connectWiFi();

  if (wifiOk) {
    setupFirebase();
  }

  // ──────────────────────────────────────────────────────────────────────────
  // HTTP endpoint /open — dipanggil oleh Laravel (AccessControlService)
  // setelah verifikasi wajah berhasil dari browser HP penghuni.
  //
  // Query params:
  //   room  → nomor kamar ("Kamar 1" / "Kamar 2" / "1" / "2")
  //   name  → nama tenant (opsional, untuk tampilan LCD)
  //
  // Contoh: GET http://<IP_ESP32>/open?room=Kamar+1&name=Budi
  // ──────────────────────────────────────────────────────────────────────────
  localServer.on("/open", HTTP_GET, handleOpenDoor);

  localServer.on("/unlock", HTTP_POST, []() {
    lcdShow("Perintah Server", "Membuka Pintu...");
    beepSuccess();
    openSolenoid1("api_unlock");
    openSolenoid2("api_unlock");
    localServer.send(200, "application/json", "{\"success\":true,\"message\":\"doors unlocked\"}");
  });

  localServer.on("/lock", HTTP_POST, []() {
    lcdShow("Perintah Server", "Mengunci Pintu...");
    beepShort();
    lockSolenoid1();
    lockSolenoid2();
    localServer.send(200, "application/json", "{\"success\":true,\"message\":\"doors locked\"}");
  });

  localServer.on("/status", HTTP_GET, []() {
    localServer.send(200, "application/json",
      "{\"device\":\"esp32-main\",\"sol1\":" + String(sol1Open ? "true" : "false") +
      ",\"sol2\":" + String(sol2Open ? "true" : "false") + "}");
  });

  localServer.begin();
  Serial.printf("[LocalSrv] Listening on port %d\n", LOCAL_SERVER_PORT);
  Serial.printf("[LocalSrv] IP ESP32 Main: %s\n", WiFi.localIP().toString().c_str());

  lcdShow("SELAMAT DATANG", "DI SUBALI HOUSE");
  Serial.println(F("[SYSTEM] Siap."));
}

void loop() {
  maintainWiFi();

  localServer.handleClient();

  if (wifiOk) {
    handleFirebaseStream();
  }

  doHeartbeat();

  handleButtons();

  if (rfid.PICC_IsNewCardPresent() && rfid.PICC_ReadCardSerial()) {
    processRfid();
    rfid.PICC_HaltA();
    rfid.PCD_StopCrypto1();
  }

  checkAutoLock();
  updateIdleLCD();
  delay(30);
}

// ─── Handler endpoint GET /open ──────────────────────────────────────────────
// Dipanggil oleh Laravel setelah face recognition berhasil dari browser HP.
// Ini menggantikan peran lama ESP32-CAM yang dulunya mengirim gambar.
void handleOpenDoor() {
  if (!localServer.hasArg("room")) {
    localServer.send(400, "application/json", "{\"success\":false,\"error\":\"missing room param\"}");
    return;
  }

  String room = localServer.arg("room");
  String name = localServer.hasArg("name") ? localServer.arg("name") : "";
  Serial.printf("[LocalSrv] Perintah buka pintu — Kamar: %s | Nama: %s\n", room.c_str(), name.c_str());

  room.trim();

  if (room == KAMAR_1_ID || room == "1" || room.endsWith(KAMAR_1_ID.substring(6))) {
    String l2 = (name.length() > 0) ? name.substring(0, 9) + " K.1" : "Kamar 1";
    lcdShow("Akses Wajah OK!", l2.c_str());
    beepSuccess();
    openSolenoid1("face_hp");
    localServer.send(200, "application/json", "{\"success\":true,\"room\":\"1\"}");

  } else if (room == KAMAR_2_ID || room == "2" || room.endsWith(KAMAR_2_ID.substring(6))) {
    String l2 = (name.length() > 0) ? name.substring(0, 9) + " K.2" : "Kamar 2";
    lcdShow("Akses Wajah OK!", l2.c_str());
    beepSuccess();
    openSolenoid2("face_hp");
    localServer.send(200, "application/json", "{\"success\":true,\"room\":\"2\"}");

  } else {
    Serial.printf("[LocalSrv] Kamar tidak dikenal: %s\n", room.c_str());
    localServer.send(400, "application/json", "{\"success\":false,\"error\":\"unknown room\"}");
  }
}

// ─── Cek apakah kamar memiliki penghuni aktif (untuk tombol fisik) ───────────
bool checkRoomAccess(String roomId) {
  if (!wifiOk) return false;

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.begin(client, String(SERVER_BASE_URL) + "/api/iot/check-room");
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<128> doc;
  doc["room_number"] = roomId;

  String body;
  serializeJson(doc, body);

  int code = http.POST(body);

  if (code != 200) {
    http.end();
    return false;
  }

  String response = http.getString();
  http.end();

  StaticJsonDocument<256> res;
  if (deserializeJson(res, response)) {
    return false;
  }

  return res["access_granted"] | res["active"] | false;
}

// ─── Tombol fisik manual ──────────────────────────────────────────────────────
void handleButtons() {

  bool btn1Now = digitalRead(BTN_SOL1);
  bool btn2Now = digitalRead(BTN_SOL2);

  if (btn1Now == LOW && btn1Prev == HIGH) {

    if (!sol1Open) {

      if (checkRoomAccess(KAMAR_1_ID)) {
        openSolenoid1("manual_button");
        lcdShow("Kamar Nomor 1", "Terbuka");
        beepSuccess();
      } else {
        lcdShow("Akses Ditolak!", "Kamar Kosong");
        beepError();
        delay(2000);
        lcdShow("Tap Kartu RFID", "Scan Wajah di HP");
      }

    } else {
      lockSolenoid1();
      lcdShow("Kamar Nomor 1", "Terkunci");
      delay(1500);
      lcdShow("Tap Kartu RFID", "Scan Wajah di HP");
    }
  }

  if (btn2Now == LOW && btn2Prev == HIGH) {

    if (!sol2Open) {

      if (checkRoomAccess(KAMAR_2_ID)) {
        openSolenoid2("manual_button");
        lcdShow("Kamar Nomor 2", "Terbuka");
        beepSuccess();
      } else {
        lcdShow("Akses Ditolak!", "Kamar Kosong");
        beepError();
        delay(2000);
        lcdShow("Tap Kartu RFID", "Scan Wajah di HP");
      }

    } else {
      lockSolenoid2();
      lcdShow("Kamar Nomor 2", "Terkunci");
      delay(1500);
      lcdShow("Tap Kartu RFID", "Scan Wajah di HP");
    }
  }

  btn1Prev = btn1Now;
  btn2Prev = btn2Now;
}

// ─── Auto-lock solenoid setelah durasi tertentu ───────────────────────────────
void checkAutoLock() {
  if (sol1Open && millis() - sol1OpenedAt >= SOLENOID_OPEN_DURATION) {
    lockSolenoid1();
    Serial.println(F("[SOL1] Auto-lock"));
    if (!sol2Open) lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
  }

  if (sol2Open && millis() - sol2OpenedAt >= SOLENOID_OPEN_DURATION) {
    lockSolenoid2();
    Serial.println(F("[SOL2] Auto-lock"));
    if (!sol1Open) lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
  }
}

// ─── WiFi ─────────────────────────────────────────────────────────────────────
void connectWiFi() {
  Serial.printf("[WiFi] SSID: %s\n", WIFI_SSID);
  lcdShow("Connecting WiFi", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  unsigned long t = millis();

  while (WiFi.status() != WL_CONNECTED) {
    if (millis() - t > 15000) {
      Serial.println(F("[WiFi] GAGAL - mode offline"));
      lcdShow("WiFi Gagal!", "Mode Offline");
      beepError();
      delay(2000);
      lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
      return;
    }

    delay(500);
    Serial.print(".");
  }

  wifiOk = true;
  Serial.printf("\n[WiFi] IP: %s\n", WiFi.localIP().toString().c_str());
  lcdShow("WiFi Terhubung!", WiFi.localIP().toString().c_str());
  beepSuccess();
  delay(1500);
}

void maintainWiFi() {
  if (WiFi.status() != WL_CONNECTED) {
    if (wifiOk) {
      wifiOk = false;
      Serial.println(F("[WiFi] Terputus, reconnect..."));
    }

    WiFi.reconnect();
    delay(1000);

  } else if (!wifiOk) {
    wifiOk = true;
    Serial.println(F("[WiFi] Kembali terhubung"));
    lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
  }
}

// ─── Firebase RTDB streaming ──────────────────────────────────────────────────
void setupFirebase() {
  fbConfig.host = FIREBASE_HOST;
  fbConfig.signer.tokens.legacy_token = FIREBASE_AUTH;
  Firebase.begin(&fbConfig, &fbAuth);
  Firebase.reconnectWiFi(true);

  // Mulai streaming mendengarkan path "/triggers"
  if (!Firebase.beginStream(firebaseStream, "/triggers")) {
    Serial.printf("[FIREBASE] Stream gagal: %s\n", firebaseStream.errorReason().c_str());
  } else {
    Serial.println(F("[FIREBASE] Streaming database aktif..."));
  }
}

void handleFirebaseStream() {
  if (!Firebase.readStream(firebaseStream)) {
    Serial.printf("[FIREBASE] Read stream error: %s\n", firebaseStream.errorReason().c_str());
    return;
  }

  if (firebaseStream.streamTimeout()) {
    Serial.println(F("[FIREBASE] Stream timeout, reconnecting..."));
    return;
  }

  // Jika ada data baru masuk ke path "/triggers"
  if (firebaseStream.streamAvailable()) {
    // Kita hanya merespon jika tipe datanya JSON
    if (firebaseStream.dataType() == "json") {
      FirebaseJson &json = firebaseStream.jsonObject();
      FirebaseJsonData jsonData;
      
      size_t len = json.iteratorBegin();
      String key, value;
      int type = 0;
      
      String room = "";
      String name = "";
      String triggerId = "";

      for (size_t i = 0; i < len; i++) {
        json.iteratorGet(i, type, key, value);
        if (type == FirebaseJson::JSON_OBJECT) {
          triggerId = key; // ini push_id unik dari Firebase (.pushJSON)
          FirebaseJson childJson;
          childJson.setJsonData(value);
          
          childJson.get(jsonData, "room");
          room = jsonData.stringValue;
          childJson.get(jsonData, "name");
          name = jsonData.stringValue;
        }
      }
      json.iteratorEnd();

      if (room.length() > 0) {
        Serial.printf("[FIREBASE] Perintah buka pintu — Kamar: %s | Nama: %s\n", room.c_str(), name.c_str());
        
        room.trim();
        if (room == KAMAR_1_ID || room == "1" || room.endsWith(KAMAR_1_ID.substring(6))) {
          String l2 = (name.length() > 0) ? name.substring(0, 9) + " K.1" : "Kamar 1";
          lcdShow("Akses Wajah OK!", l2.c_str());
          beepSuccess();
          openSolenoid1("firebase_face");
        } 
        else if (room == KAMAR_2_ID || room == "2" || room.endsWith(KAMAR_2_ID.substring(6))) {
          String l2 = (name.length() > 0) ? name.substring(0, 9) + " K.2" : "Kamar 2";
          lcdShow("Akses Wajah OK!", l2.c_str());
          beepSuccess();
          openSolenoid2("firebase_face");
        }

        // HAPUS trigger di database setelah dieksekusi agar tidak terulang
        Firebase.deleteNode(firebaseStream, "/triggers/" + triggerId);
      }
    }
  }
}

// ─── RFID Processing ──────────────────────────────────────────────────────────
void processRfid() {
  String uid = "";

  for (byte i = 0; i < rfid.uid.size; i++) {
    if (rfid.uid.uidByte[i] < 0x10) uid += "0";
    uid += String(rfid.uid.uidByte[i], HEX);
  }

  uid.toUpperCase();

  if (uid == lastUID && millis() - lastUIDTime < RFID_DEBOUNCE) return;

  lastUID = uid;
  lastUIDTime = millis();

  Serial.printf("[RFID] UID: %s\n", uid.c_str());
  lcdShow("Memproses...", uid.c_str());
  beepShort();

  if (!wifiOk) {
    lcdShow("Tidak Ada WiFi", "Akses Ditolak!");
    beepError();
    delay(2500);
    lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
    return;
  }

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.begin(client, String(SERVER_BASE_URL) + "/api/iot/verify");
  http.addHeader("Content-Type", "application/json");
  http.addHeader("Accept", "application/json");
  http.setTimeout(8000);

  StaticJsonDocument<200> req;
  req["rfid_code"]    = uid;
  req["device_id"]    = DEVICE_ID;
  req["access_method"] = "rfid";

  String reqBody;
  serializeJson(req, reqBody);
  Serial.printf("Body Request: %s\n", reqBody.c_str());
  int httpCode = http.POST(reqBody);
  Serial.printf("[HTTP] verify: %d\n", httpCode);

  if (httpCode == 200) {
    String payload = http.getString();
    StaticJsonDocument<512> res;
    DeserializationError err = deserializeJson(res, payload);

    if (err) {
      Serial.printf("[JSON] Err: %s\n", err.c_str());
      lcdShow("Error Sistem!", "Coba Lagi");
      beepError();
      delay(2000);
      lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");

    } else {
      bool granted    = res["access_granted"] | false;
      const char* name = res["tenant_name"]   | "";
      const char* room = res["room_number"]   | "";
      const char* msg  = res["message"]       | "Error";

      if (granted) {
        Serial.printf("[ACCESS] Granted: %s Kamar %s\n", name, room);
        beepSuccess();

        String roomStr = String(room);
        roomStr.trim();

        if (roomStr == KAMAR_1_ID) {
          String l2 = String(name).substring(0, 9) + " K.1";
          lcdShow("Akses Diterima!", l2.c_str());
          openSolenoid1("rfid");
          Serial.printf("[DOOR] Membuka solenoid %s\n", KAMAR_1_ID.c_str());
        } else if (roomStr == KAMAR_2_ID) {
          String l2 = String(name).substring(0, 9) + " K.2";
          lcdShow("Akses Diterima!", l2.c_str());
          openSolenoid2("rfid");
          Serial.printf("[DOOR] Membuka solenoid %s\n", KAMAR_2_ID.c_str());
        }

        logAccess(uid, "granted", "rfid");

      } else {
        Serial.printf("[ACCESS] Denied: %s\n", msg);
        lcdShow("Akses Ditolak!", String(msg).substring(0, 16).c_str());
        beepError();
        logAccess(uid, "denied", "rfid");
        delay(3000);
        lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
      }
    }

  } else {
    Serial.printf("[HTTP] Err: %d\n", httpCode);
    lcdShow("Server Error", ("Code:" + String(httpCode)).c_str());
    beepError();
    delay(2000);
    lcdShow("Tap Kartu RFID  ", "Scan Wajah di HP");
  }

  http.end();
}

// ─── Log akses ke server ──────────────────────────────────────────────────────
void logAccess(String uid, String status, String method) {
  if (!wifiOk) return;
  
  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.begin(client, String(SERVER_BASE_URL) + "/api/iot/log");
  http.addHeader("Content-Type", "application/json");
  http.setTimeout(5000);

  StaticJsonDocument<256> doc;
  doc["rfid_code"]    = uid;
  doc["access_status"] = status;
  doc["access_method"] = method;
  doc["door_status"]  = (sol1Open || sol2Open) ? "unlocked" : "locked";
  doc["device_id"]    = DEVICE_ID;

  String body;
  serializeJson(doc, body);

  int c = http.POST(body);
  Serial.printf("[LOG] code: %d\n", c);

  http.end();
}

// ─── Heartbeat ke server ──────────────────────────────────────────────────────
void doHeartbeat() {
  if (!wifiOk || millis() - lastHeartbeat < HEARTBEAT_INTERVAL) return;

  lastHeartbeat = millis();

  WiFiClientSecure client;
  client.setInsecure();

  HTTPClient http;
  http.begin(client, String(SERVER_BASE_URL) + "/api/iot/heartbeat");
  http.addHeader("Content-Type", "application/json");
  http.setTimeout(5000);

  StaticJsonDocument<160> doc;
  doc["device_id"] = DEVICE_ID;
  doc["uptime_ms"] = millis();
  doc["sol1_open"] = sol1Open;
  doc["sol2_open"] = sol2Open;
  doc["rssi"]      = WiFi.RSSI();

  String body;
  serializeJson(doc, body);

  int c = http.POST(body);
  Serial.printf("[HB] code: %d\n", c);

  http.end();
}

// ─── Solenoid controls ────────────────────────────────────────────────────────
void openSolenoid1(const char* reason) {
  digitalWrite(RELAY_SOL1, LOW);
  sol1Open = true;
  sol1OpenedAt = millis();
  Serial.printf("[SOL1] BUKA (%s)\n", reason);
}

void lockSolenoid1() {
  digitalWrite(RELAY_SOL1, HIGH);
  sol1Open = false;
  Serial.println(F("[SOL1] KUNCI"));
}

void openSolenoid2(const char* reason) {
  digitalWrite(RELAY_SOL2, LOW);
  sol2Open = true;
  sol2OpenedAt = millis();
  Serial.printf("[SOL2] BUKA (%s)\n", reason);
}

void lockSolenoid2() {
  digitalWrite(RELAY_SOL2, HIGH);
  sol2Open = false;
  Serial.println(F("[SOL2] KUNCI"));
}

// ─── LCD helper ───────────────────────────────────────────────────────────────
void lcdShow(const char* l1, const char* l2) {
  lcd.clear();
  lcd.setCursor(0, 0);
  lcd.print(l1);
  lcd.setCursor(0, 1);
  lcd.print(l2);
}

// ─── Buzzer helpers ───────────────────────────────────────────────────────────
void beepShort() {
  digitalWrite(BUZZER, HIGH);
  delay(80);
  digitalWrite(BUZZER, LOW);
}

void beepSuccess() {
  for (int i = 0; i < 2; i++) {
    digitalWrite(BUZZER, HIGH);
    delay(150);
    digitalWrite(BUZZER, LOW);
    delay(80);
  }
}

void beepError() {
  digitalWrite(BUZZER, HIGH);
  delay(700);
  digitalWrite(BUZZER, LOW);
}
