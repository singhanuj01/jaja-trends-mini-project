<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\MessageCampaignRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\MessageCampaignResource;
use App\Models\MessageCampaign;
use App\Services\MessageCampaignService;
use Exception;
use Illuminate\Http\Request;

class MessageCampaignController extends AdminController
{
    public function __construct(private MessageCampaignService $messageCampaignService)
    {
        parent::__construct();
        $this->middleware(['permission:subscribers'])->only('index', 'store', 'show', 'customers');
    }

    public function index(Request $request)
    {
        try {
            return MessageCampaignResource::collection($this->messageCampaignService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(MessageCampaignRequest $request)
    {
        try {
            return new MessageCampaignResource($this->messageCampaignService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(MessageCampaign $messageCampaign)
    {
        try {
            return new MessageCampaignResource($this->messageCampaignService->show($messageCampaign));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function customers(Request $request)
    {
        try {
            return CustomerResource::collection($this->messageCampaignService->customers($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
