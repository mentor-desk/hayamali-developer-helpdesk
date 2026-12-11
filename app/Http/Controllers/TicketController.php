<?php

namespace App\Http\Controllers;

use App\Actions\StoreTicketAction;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Http\Resources\TicketResource;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TicketController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected TicketService $ticketService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('viewAny', Ticket::class);
        $query = Ticket::query()
            ->forUser($request->user())
            ->withStatus($request->input('status'))
            ->withPriority($request->input('priority'))
            ->latest()
            ->paginate(10);

        return TicketResource::collection($query);

    }

    public function store(StoreTicketRequest $request, StoreTicketAction $action)
    {
        $this->authorize('create', Ticket::class);
        $validated = $request->validated();

        $userId = $request->user()?->id;

        if ($userId === null) {
            abort(Response::HTTP_UNAUTHORIZED);
        }

        $ticket = $action->execute($validated, $userId);

        return (new TicketResource($ticket))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function update(UpdateTicketRequest $request, Ticket $ticket)
    {
        $this->authorize('update', $ticket);
        $updateTicket = $this->ticketService->updateTicket($request->validated(), $ticket);

        return (new TicketResource($updateTicket))->response()
            ->setStatusCode(Response::HTTP_OK);
    }
}
