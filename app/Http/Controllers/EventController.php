<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'event_name' => 'required|string',
            'start_date' => 'required|date',
            'end_date'   => 'required|date|after_or_equal:start_date',
            'organizer'  => 'required|string',
            'tickets'    => 'array'
        ]);

        DB::beginTransaction();
        try {
            $event = Event::create($request->only(['event_name', 'event_description', 'start_date', 'end_date', 'organizer']));

            foreach ($request->tickets as $ticket) {
                $event->tickets()->create([
                    'ticket_no' => $ticket['ticket_no'],
                    'price'     => $ticket['price'],
                ]);
            }

            DB::commit();
            return response()->json(['message' => 'Event created successfully', 'event' => $event->load('tickets')]);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function index()
    {
        return Event::with('tickets')->get();
    }



    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);
        $event->update($request->only(['event_name', 'event_description', 'start_date', 'end_date', 'organizer']));


        if ($request->has('tickets')) {
            foreach ($request->tickets as $ticketData) {
                if (isset($ticketData['id'])) {

                    $ticket = Ticket::find($ticketData['id']);
                    if ($ticket) {
                        $ticket->update([
                            'ticket_no' => $ticketData['ticket_no'],
                            'price'     => $ticketData['price']
                        ]);
                    }
                } else {

                    $event->tickets()->create([
                        'ticket_no' => $ticketData['ticket_no'],
                        'price'     => $ticketData['price']
                    ]);
                }
            }
        }

        return response()->json(['message' => 'Event updated', 'event' => $event->load('tickets')]);
    }

    // Delete event
    public function destroy($id)
    {
        Event::findOrFail($id)->delete();
        return response()->json(['message' => 'Event deleted']);
    }

    // Delete single ticket
    public function deleteTicket($id)
    {
        Ticket::findOrFail($id)->delete();
        return response()->json(['message' => 'Ticket deleted']);
    }

    // Show single event with tickets
    public function show($id)
    {
        $event = Event::with('tickets')->find($id);
        if (!$event) {
            return response()->json(['error' => 'Event not found'], 404);
        }
        return response()->json($event);
    }
}
