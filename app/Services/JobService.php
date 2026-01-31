<?php

namespace App\Services;

use App\Models\Job;

class JobService
{
    public function create(array $data): Job
    {
        return Job::create([
            'title' => $data['title'],
            'description' => $data['description'],
            'status' => 'open',
        ]);
    }

    public function getAll(array $params = [])
    {
        $search = $params['search'] ?? '';
        $limit = $params['limit'] ?? 10;
        $page = $params['page'] ?? 1;

        $query = Job::query();

        if ($search) {
            $query->where('title', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%");
        }

        $paginated = $query->latest()->paginate($limit, ['*'], 'page', $page);

        return [
            'data' => $paginated->map(function ($job) {
                return [
                    'id' => $job->id,
                    'title' => $job->title,
                    'status' => $job->status,
                    'total_candidates' => $job->candidates()->count(),
                    'required_skill_count' => $job->skillTags()->where('requirement_type', 'required')->count(),
                    'created_at' => $job->created_at->format('Y-m-d'),
                ];
            }),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
                'last_page' => $paginated->lastPage(),
            ],
        ];
    }

    public function getById(int $id)
    {
        $job=Job::find($id);
        return [
            'id' => $job->id,
            'title' => $job->title,
            'description' => $job->description,
            'status' => $job->status,
            'total_candidates' => $job->candidates()->count(),
            'required_skill_count' => $job->skillTags()->where('requirement_type', 'required')->count(),
            'created_at' => $job->created_at->format('Y-m-d'),
            'skill_tags' => $job->skillTags->map(function ($tag) {
                return [
                    'id' => $tag->id,
                    'skill_name' => $tag->skill_name,
                    'required_level' => $tag->required_level,
                    'requirement_type' => $tag->requirement_type,
                  
                ];
            }),
        ];
    }

    public function update(Job $job, array $data): Job
    {
        $job->update($data);
        return $job;
    }

    public function delete(Job $job): bool
    {
        return $job->delete();
    }
}
