<?php

namespace App\Presentation\Admin\Adminpage;

use App\Model\UserFacade;
use App\Model\ClientFacade;
use App\Model\WorkFacade;
use Nette;
use App\Presentation\Accessory\RequireAdminRole;
use App\Presentation\Accessory\RequireLoggedUser;

final class AdminpagePresenter extends Nette\Application\UI\Presenter
{
    use RequireLoggedUser;
    use RequireAdminRole;

    public function __construct(
        private UserFacade $userFacade,
        private ClientFacade $clientFacade,
        private WorkFacade $workFacade,
    ) {
    }

    public function renderDefault(): void
    {
        $this->template->active = "default"; // Dashboard active state

        // Dashboard Statistics
        $this->template->totalUsers = $this->userFacade->countUsers();
        $this->template->totalClients = $this->clientFacade->countClients();
        $this->template->logsToday = $this->workFacade->countLogsToday();
        $this->template->newUsersThisWeek = $this->userFacade->countNewUsers();

        // Recent Activity Lists
        $this->template->newUsers = $this->userFacade->getLatestUsers(5);
        $this->template->recentLogs = $this->workFacade->getLatestLogs(3);

        // Chart Logic
        $this->prepareChartData();
    }

    private function prepareChartData(): void
    {
        $today = new \DateTime();
        $start = (clone $today)->modify('-6 days')->setTime(0, 0);
        $end = (clone $today)->setTime(23, 59);

        $logs = $this->workFacade->getLogsBetween($start, $end);
        $chartData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = (clone $today)->modify("-$i days");
            $key = $date->format('Y-m-d');
            $chartData[$key] = [
                'label' => $date->format('D'),
                'minutes' => 0,
                'isToday' => $i === 0,
                'height' => 0
            ];
        }

        foreach ($logs as $log) {
            $dateKey = $log->start_time->format('Y-m-d');
            if (isset($chartData[$dateKey])) {
                $diff = $log->end_time->diff($log->start_time);
                $chartData[$dateKey]['minutes'] += ($diff->h * 60) + $diff->i;
            }
        }

        $maxMinutes = 960;
        foreach ($chartData as &$day) {
            $percent = ($day['minutes'] / $maxMinutes) * 100;
            $day['height'] = $percent > 100 ? 100 : $percent;
            $day['formatted'] = floor($day['minutes'] / 60) . 'h ' . ($day['minutes'] % 60) . 'm';
        }

        $this->template->chartData = $chartData;
    }
}