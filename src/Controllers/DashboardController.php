<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Repositories\DailyRecordRepository;
use App\Services\StatisticsService;
use App\Support\RecordFilter;

/**
 * FR-01 Dashboard "Overview": ringkasan (FR-02), grafik & statistik (FR-03),
 * dan tabel Recent Records dengan pencarian/filter/paginasi (FR-04, FR-06, FR-13, FR-14).
 */
final class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = $this->requireUser();

        /** @var DailyRecordRepository $records */
        $records = $this->container->get(DailyRecordRepository::class);
        /** @var StatisticsService $statistics */
        $statistics = $this->container->get(StatisticsService::class);

        $filter = RecordFilter::fromRequest($this->request);
        $perPageOptions = $this->container->config('app')['per_page_options'] ?? [10, 25, 50];
        $perPage = (int) $this->request->query('per_page', $perPageOptions[0]);
        if (!in_array($perPage, $perPageOptions, true)) {
            $perPage = $perPageOptions[0];
        }
        $page = max(1, (int) $this->request->query('page', 1));
        $period = $this->request->string('period', '30');

        return $this->render('dashboard/index', [
            'pageTitle' => 'Overview',
            'activeNav' => 'dashboard',
            'user' => $user,
            'summary' => $statistics->dailySummary($user),
            'chart' => $statistics->chartSeries($user, 30),
            'stats' => $statistics->periodStats($user, $period),
            'periods' => StatisticsService::PERIODS,
            'records' => $records->paginate((int) $user->getId(), $filter, $page, $perPage),
            'months' => $records->months((int) $user->getId()),
            'filter' => $filter,
            'perPage' => $perPage,
            'perPageOptions' => $perPageOptions,
        ]);
    }
}
