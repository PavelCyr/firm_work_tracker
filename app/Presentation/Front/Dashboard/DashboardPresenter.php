<?php

declare(strict_types=1);

namespace App\Presentation\Front\Dashboard;

use App\Model\ClientFacade;
use App\Model\WorkFacade;
use Nette;
use App\Presentation\Accessory\RequireLoggedUser;

final class DashboardPresenter extends Nette\Application\UI\Presenter
{
	use RequireLoggedUser;

	public function __construct(
		private ClientFacade $clientFacade,
		private WorkFacade $workFacade,
	) {
	}

	public function renderDefault(): void
	{
		$userId = $this->getUser()->getId();
		$this->template->active = 'dashboard';

		// 1. STATS
		// Count clients assigned to this user
		$this->template->myClientsCount = $this->clientFacade->getAll()
			->where('user_id', $userId)
			->count('*');

		// Calculate hours worked today
		$todayLogs = $this->workFacade->getAll()
			->where('user_id', $userId)
			->where('start_time >= ?', new \DateTime('today'));

		$minutesToday = 0;
		foreach ($todayLogs as $log) {
			$diff = $log->start_time->diff($log->end_time);
			$minutesToday += ($diff->h * 60) + $diff->i;
		}
		$this->template->hoursToday = round($minutesToday / 60, 1);

		// Total logs count
		$this->template->totalLogs = $this->workFacade->getAll()
			->where('user_id', $userId)
			->count('*');

		// 2. CHART DATA (Last 7 Days)
		$chartData = [];
		$maxHours = 1; // Prevent division by zero

		for ($i = 6; $i >= 0; $i--) {
			$date = (new \DateTime())->modify("-$i days");
			$dayStart = (clone $date)->setTime(0, 0);
			$dayEnd = (clone $date)->setTime(23, 59, 59);

			$logs = $this->workFacade->getAll()
				->where('user_id', $userId)
				->where('start_time >= ? AND start_time <= ?', $dayStart, $dayEnd);

			$minutes = 0;
			foreach ($logs as $log) {
				$diff = $log->start_time->diff($log->end_time);
				$minutes += ($diff->h * 60) + $diff->i;
			}
			$hours = round($minutes / 60, 1);
			if ($hours > $maxHours)
				$maxHours = $hours;

			$chartData[] = [
				'label' => $date->format('D'), // Mon, Tue
				'formatted' => $hours . 'h',
				'value' => $hours,
				'isToday' => $i === 0,
			];
		}

		// Calculate height percentage for CSS
		foreach ($chartData as &$day) {
			$day['height'] = ($day['value'] / $maxHours) * 100;
			// Min height for visual rendering
			if ($day['height'] < 5)
				$day['height'] = 5;
		}
		$this->template->chartData = $chartData;

		// 3. RIGHT PANEL: My Assigned Clients (Limit 5)
		$this->template->myClients = $this->clientFacade->getAll()
			->where('user_id', $userId)
			->limit(5);

		// 4. BOTTOM PANEL: Recent Work Logs (Limit 3)
		$this->template->recentLogs = $this->workFacade->getAll()
			->where('user_id', $userId)
			->limit(3);
	}
}