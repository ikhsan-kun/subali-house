<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\Booking;
use Illuminate\Http\Request;

class FrontendController extends Controller
{
    /**
     * Display homepage
     */
    public function index()
{
    $availableRooms = Room::where('status', 'available')
        ->orderByRaw("CAST(REPLACE(room_number, 'Kamar ', '') AS UNSIGNED)")
        ->limit(4)
        ->get();
        
    return view('frontend.index', compact('availableRooms'));
}

    /**
     * Display all rooms
     */
    public function rooms(Request $request)
    {
        $query = Room::query();

        // Filter by floor
        if ($request->has('floor') && $request->floor) {
            $query->where('floor', $request->floor);
        }

        // Filter by price range
        if ($request->has('min_price') && $request->min_price) {
            $query->where('price', '>=', $request->min_price);
        }
        if ($request->has('max_price') && $request->max_price) {
            $query->where('price', '<=', $request->max_price);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where('room_number', 'like', '%' . $request->search . '%');
        }

        $rooms = $query->orderBy('floor')->orderBy('room_number')->paginate(12);
        $floors = Room::distinct()->pluck('floor')->sort()->values();

        return view('frontend.rooms', compact('rooms', 'floors'));
    }

    /**
     * Display room detail
     */
    public function roomDetail(Room $room)
    {
        return view('frontend.room-detail', compact('room'));
    }

    /**
     * Display about page
     */
    public function about()
    {
        return view('frontend.about');
    }

    /**
     * Display contact page
     */
    public function contact()
    {
        return view('frontend.contact');
    }

    /**
     * Submit contact form
     */
    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'message' => 'required|string|max:1000',
        ]);

        // Here you would typically save to database or send email
        // For now, we'll just return success
        return redirect()->back()->with('success', 'Pesan Anda telah terkirim! Kami akan segera menghubungi Anda.');
    }
}