<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Jobs\ChangeJobStatusAction;
use App\Actions\Jobs\CreateJobAction;
use App\Actions\Jobs\DeleteJobAction;
use App\Actions\Jobs\DeleteManyJobsAction;
use App\Actions\Jobs\UpdateJobAction;
use App\Enums\OptionType;
use App\Http\Requests\Jobs\ChangeJobStatusRequest;
use App\Http\Requests\Jobs\DeleteManyJobsRequest;
use App\Http\Requests\Jobs\StoreJobRequest;
use App\Http\Requests\Jobs\UpdateJobRequest;
use App\Models\JobPosting;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class JobController extends Controller
{
    public function store(StoreJobRequest $request, CreateJobAction $create): JsonResponse
    {
        $job = $create->execute($request->user(), $request->validated());

        return response()->json([
            'message' => __('master.job_created'),
            'data' => $this->payload($job),
        ], 201);
    }

    public function update(UpdateJobRequest $request, JobPosting $job, UpdateJobAction $update): JsonResponse
    {
        $job = $update->execute($job, $request->validated());

        return response()->json([
            'message' => __('master.job_updated'),
            'data' => $this->payload($job),
        ]);
    }

    public function status(ChangeJobStatusRequest $request, JobPosting $job, ChangeJobStatusAction $change): JsonResponse
    {
        $status = $request->targetStatus();

        if ($status === null) {
            throw ValidationException::withMessages(['stage_key' => __('master.status_invalid')]);
        }

        $job = $change->execute($job, $status);

        return response()->json([
            'message' => __('master.status_changed'),
            'data' => [
                ...$this->payload($job),
                'stage_key' => $status->stage_key->value,
                'status_name' => $status->name,
            ],
        ]);
    }

    public function destroy(JobPosting $job, DeleteJobAction $delete): JsonResponse
    {
        Gate::authorize('delete', $job);

        $delete->execute($job);

        return response()->json(['message' => __('master.job_deleted')]);
    }

    /** Hapus banyak lowongan sekaligus. Balasan memuat id yang benar-benar terhapus. */
    public function destroyMany(DeleteManyJobsRequest $request, DeleteManyJobsAction $deleteMany): JsonResponse
    {
        $deletedIds = $deleteMany->execute($request->user(), $request->ids());

        return response()->json([
            'data' => [
                'deleted_ids' => $deletedIds,
                'count' => count($deletedIds),
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(JobPosting $job): array
    {
        $options = [];

        foreach (OptionType::cases() as $type) {
            $column = $type->jobPostingColumn();
            $options[$column] = $job->{$column};
        }

        return [
            'id' => $job->id,
            'status_id' => $job->status_id,
            'title' => $job->title,
            'company' => $job->company,
            ...$options,
            'salary_min' => $job->salary_min,
            'salary_max' => $job->salary_max,
            'found_at' => $job->found_at?->toDateString(),
            'deadline' => $job->deadline?->toDateString(),
            'applied_at' => $job->applied_at?->toDateString(),
            'status_changed_at' => $job->status_changed_at?->toIso8601String(),
            'link' => $job->link,
            'recruiter_name' => $job->recruiter_name,
            'recruiter_contact' => $job->recruiter_contact,
            'needs_cv' => $job->needs_cv,
            'needs_portfolio' => $job->needs_portfolio,
            'needs_cover' => $job->needs_cover,
            'needs_cert' => $job->needs_cert,
            'notes' => $job->notes,
        ];
    }
}
