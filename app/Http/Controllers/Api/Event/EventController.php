<?php

namespace App\Http\Controllers\Api\Event;

use App\Exceptions\Event\EventException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateEventRequest;
use App\Http\Requests\UpdatedEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Services\MediaServices;
use App\Models\Event;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Events
 *
 * Endpoints for browsing, searching, creating, and managing events.
 */
class EventController extends Controller
{
    use ApiResponseTrait;

    protected $mediaServices;

    public function __construct(MediaServices $mediaServices)
    {
        $this->mediaServices = $mediaServices;
    }

    /**
     * List all events (paginated)
     *
     * @queryParam per_page integer Results per page. Example: 15
     */
    public function index(Request $request)
    {
        $events = Event::with('category')->paginate($request->per_page ?? 15);

        return $this->successPaginated(
            EventResource::collection($events),
            $events,
            'Events retrieved successfully'
        );
    }

    /**
     * List all events with their category
     */
    public function eventAllCategories()
    {
        $events = Event::with('category')->get();

        return $this->success(EventResource::collection($events));
    }

    private function returnEvent($id)
    {
        return Event::find($id);
    }

    /**
     * Get a single event
     *
     * @urlParam id integer required The event ID. Example: 1
     */
    public function show($id)
    {
        $event = $this->returnEvent($id);

        if (! $event) {
            throw EventException::notFound();
        }

        return $this->success(new EventResource($event));
    }

    /**
     * Get a single event with its category
     *
     * @urlParam id integer required The event ID. Example: 1
     */
    public function eventWithCategories($id)
    {
        $event = Event::with('category')->find($id);

        if (! $event) {
            throw EventException::notFound();
        }

        return $this->success(new EventResource($event));
    }

    /**
     * Create an event
     *
     * Requires role "admin" or "organizer". The event is automatically linked
     * to the authenticated user as its owner.
     *
     * @authenticated
     *
     * @bodyParam title string required Example: Summer Concert
     * @bodyParam description string required Example: An open-air music festival.
     * @bodyParam location string required Example: Cairo, Egypt
     * @bodyParam start_time string required Example: 2026-08-01 18:00:00
     * @bodyParam end_time string required Example: 2026-08-01 23:00:00
     * @bodyParam available_seats integer required Example: 200
     * @bodyParam price number The ticket price, 0 for free events. Example: 25.00
     * @bodyParam category_id integer required Example: 1
     * @bodyParam image file Cover image file.
     * @bodyParam images file[] Gallery image files.
     */
    public function create(CreateEventRequest $request)
    {
        $request->validated();

        if (! auth()->check()) {
            throw EventException::unauthenticated();
        }

        $event = Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'location' => $request->location,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'available_seats' => $request->available_seats,
            'price' => $request->price ?? 0,
            'category_id' => $request->category_id,
            'user_id' => auth()->id(),
        ]);

        if ($request->hasFile('image')) {
            $this->mediaServices->upload($event, $request->file('image'), 'event_cover');
        }

        if ($request->hasFile('images')) {
            $this->mediaServices->upload($event, $request->file('images'), 'event_gallery');
        }

        return $this->created(new EventResource($event), 'Event created successfully');
    }

    /**
     * Update an event
     *
     * Only the event's owner or an admin can update it.
     *
     * @authenticated
     *
     * @urlParam id integer required The event ID. Example: 1
     * @bodyParam title string Example: Summer Concert (Updated)
     * @bodyParam price number Example: 30.00
     */
    public function update(UpdatedEventRequest $request, $id)
    {
        $request->validated();

        $event = Event::find($id);

        if (! $event) {
            throw EventException::notFound();
        }

        if (Gate::denies('update', $event)) {
            throw EventException::forbidden();
        }

        $event->update([
            'title' => $request->title ?? $event->title,
            'description' => $request->description ?? $event->description,
            'location' => $request->location ?? $event->location,
            'start_time' => $request->start_time ?? $event->start_time,
            'end_time' => $request->end_time ?? $event->end_time,
            'available_seats' => $request->available_seats ?? $event->available_seats,
            'price' => $request->price ?? $event->price,
            'category_id' => $request->category_id ?? $event->category_id,
        ]);

        if ($request->hasFile('image')) {
            $this->mediaServices->update($event, $request->file('image'), 'event_cover');
        }

        if ($request->hasFile('images')) {
            $this->mediaServices->update($event, $request->file('images'), 'event_gallery');
        }

        return $this->success(new EventResource($event), 'Event updated successfully');
    }

    /**
     * Delete an event
     *
     * Only the event's owner or an admin can delete it.
     *
     * @authenticated
     *
     * @urlParam id integer required The event ID. Example: 1
     */
    public function delete($id)
    {
        $event = $this->returnEvent($id);

        if (! $event) {
            throw EventException::notFound();
        }

        if (Gate::denies('delete', $event)) {
            throw EventException::forbidden();
        }

        $this->mediaServices->deleteMedia($event, 'main_image');

        $event->delete();

        return $this->success(message: 'Event Deleted Successfully');
    }

    /**
     * Search and filter events
     *
     * All parameters are optional and can be combined.
     *
     * @queryParam keyword string Search in title, description, and location. Example: concert
     * @queryParam category_id integer Filter by category. Example: 2
     * @queryParam location string Filter by location (partial match). Example: Cairo
     * @queryParam date_from date Only events starting on or after this date. Example: 2026-08-01
     * @queryParam date_to date Only events starting on or before this date. Example: 2026-12-31
     * @queryParam available_only boolean Only events with available seats. Example: true
     * @queryParam sort_by string One of start_time, title, available_seats, created_at. Example: start_time
     * @queryParam sort_order string asc or desc. Example: asc
     * @queryParam per_page integer Results per page. Example: 10
     */
    public function search(Request $request)
    {
        $query = Event::with('category');

        if ($request->filled('keyword')) {
            $keyword = $request->keyword;
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', "%{$request->location}%");
        }

        if ($request->filled('date_from')) {
            $query->whereDate('start_time', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('start_time', '<=', $request->date_to);
        }

        if ($request->boolean('available_only')) {
            $query->where('available_seats', '>', 0);
        }

        $allowedSortColumns = ['start_time', 'title', 'available_seats', 'created_at'];
        $sortBy = in_array($request->sort_by, $allowedSortColumns) ? $request->sort_by : 'start_time';
        $sortOrder = strtolower($request->sort_order) === 'desc' ? 'desc' : 'asc';

        $query->orderBy($sortBy, $sortOrder);

        $events = $query->paginate($request->per_page ?? 10);

        return $this->successPaginated(
            EventResource::collection($events),
            $events,
            'Events retrieved successfully'
        );
    }
}