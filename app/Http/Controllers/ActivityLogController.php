<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\ArtistAsset;
use App\Models\AppSettings;
use App\Models\Background;
use App\Models\Filter;
use App\Models\Media;
use App\Models\Printer;
use App\Models\Team;
use App\Models\User;
use App\Models\Video;
use App\Utils\Constants;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $trackedModels = [
            Artist::class,
            ArtistAsset::class,
            AppSettings::class,
            Background::class,
            Filter::class,
            Media::class,
            Printer::class,
            Team::class,
            User::class,
            Video::class,
        ];

        $query = Activity::query()
            ->with(['causer', 'subject'])
            ->whereIn('subject_type', $trackedModels)
            ->latest();

        if ($request->filled('dateRange')) {
            [$startRaw, $endRaw] = explode('to', $request->dateRange);

            try {
                $startDate = Carbon::parse(trim($startRaw))->startOfDay();
                $endDate = Carbon::parse(trim($endRaw))->endOfDay();
                $query->whereBetween('created_at', [$startDate, $endDate]);
            } catch (\Throwable $e) {
                // Ignore invalid date filter and show unfiltered logs.
            }
        }

        if ($request->filled('model')) {
            $query->where('subject_type', $request->string('model')->toString());
        }

        if ($request->filled('event')) {
            $event = $request->string('event')->toString();
            if ($event === 'created') {
                $query->whereIn('event', ['created', 'restored']);
            } else {
                $query->where('event', $event);
            }
        }

        if ($request->filled('admin_email')) {
            $adminEmail = $request->string('admin_email')->toString();
            $query->whereHas('causer', function ($builder) use ($adminEmail) {
                $builder->where('email', $adminEmail);
            });
        }

        if ($request->filled('search')) {
            $search = $request->string('search')->toString();
            $query->where(function ($builder) use ($search) {
                $like = '%' . $search . '%';
                $builder
                    ->where('event', 'like', $like)
                    ->orWhere('description', 'like', $like)
                    ->orWhere('log_name', 'like', $like)
                    ->orWhere('subject_type', 'like', $like)
                    ->orWhere('subject_id', 'like', $like)
                    ->orWhere('properties', 'like', $like)
                    ->orWhereHas('causer', function ($causerQuery) use ($search) {
                        $causerQuery
                            ->where('email', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })
                    ->orWhereHasMorph(
                        'subject',
                        [
                            Artist::class,
                            ArtistAsset::class,
                            AppSettings::class,
                            Background::class,
                            Filter::class,
                            Media::class,
                            Printer::class,
                            Team::class,
                            User::class,
                            Video::class,
                        ],
                        function ($subjectQuery, $type) use ($like) {
                            if (in_array($type, [Artist::class, Background::class, Filter::class, Team::class, Media::class, Video::class], true)) {
                                $subjectQuery->where('name', 'like', $like);
                                return;
                            }

                            if ($type === Printer::class) {
                                $subjectQuery
                                    ->where('printer_name', 'like', $like)
                                    ->orWhere('booth_name', 'like', $like)
                                    ->orWhere('alert_emails', 'like', $like);
                                return;
                            }

                            if ($type === User::class) {
                                $subjectQuery
                                    ->where('email', 'like', $like)
                                    ->orWhere('name', 'like', $like);
                                return;
                            }

                            if ($type === AppSettings::class) {
                                $subjectQuery
                                    ->where('key', 'like', $like)
                                    ->orWhere('value', 'like', $like)
                                    ->orWhere('tag', 'like', $like);
                                return;
                            }

                            if ($type === ArtistAsset::class) {
                                $subjectQuery
                                    ->where('thumbnail', 'like', $like)
                                    ->orWhere('fullimage', 'like', $like);
                            }
                        }
                    );
            });
        }

        $logs = $query->paginate(15)->withQueryString();

        $modelOptions = [
            Artist::class => 'Artist',
            ArtistAsset::class => 'Artist Asset',
            AppSettings::class => 'App Settings',
            Background::class => 'Background',
            Filter::class => 'Filter',
            Media::class => 'Media',
            Printer::class => 'Printer',
            Team::class => 'Team',
            User::class => 'User',
            Video::class => 'Artist Video',
        ];

        $adminEmails = User::query()
            ->where('role', Constants::ROLE_ADMIN)
            ->whereNotNull('email')
            ->orderBy('email')
            ->pluck('email');

        return view('activity_logs.index', compact('logs', 'modelOptions', 'adminEmails'));
    }
}
