<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\AdvertisementRequest;
use App\Http\Requests\PaginateRequest;
use App\Http\Resources\AdvertisementResource;
use App\Models\Advertisement;
use App\Services\AdvertisementService;
use Exception;

class AdvertisementController extends AdminController
{
    private AdvertisementService $advertisementService;

    public function __construct(AdvertisementService $advertisementService)
    {
        parent::__construct();
        $this->advertisementService = $advertisementService;
    }

    public function index(PaginateRequest $request)
    {
        try {
            return AdvertisementResource::collection($this->advertisementService->list($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function summary(PaginateRequest $request)
    {
        try {
            return response(['data' => $this->advertisementService->summary($request)]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function sync()
    {
        try {
            return response(['data' => $this->advertisementService->sync()]);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function store(AdvertisementRequest $request)
    {
        try {
            return new AdvertisementResource($this->advertisementService->store($request));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function show(Advertisement $advertisement)
    {
        try {
            return new AdvertisementResource($advertisement);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function update(AdvertisementRequest $request, Advertisement $advertisement)
    {
        try {
            return new AdvertisementResource($this->advertisementService->update($request, $advertisement));
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }

    public function destroy(Advertisement $advertisement)
    {
        try {
            $this->advertisementService->destroy($advertisement);
            return response('', 202);
        } catch (Exception $exception) {
            return response(['status' => false, 'message' => $exception->getMessage()], 422);
        }
    }
}
