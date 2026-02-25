<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;

final class UserSettingFacade
{

    private const
        TableName = 'user_setting',
        ColumnId = 'id',
        ColumnUserId = 'user_id',
        ColumnHasIco = 'has_ico',
        ColumnHasDic = 'has_dic',
        ColumnIco = 'ico',
        ColumnDic = 'dic',
        ColumnHasFixedPayment = 'has_fixed_payment',
        ColumnFixedPayment = 'fixed_payment',
        ColumnHasHourlyPayment = 'has_hourly_payment',
        ColumnHourlyPayment = 'hourly_rate',
        ColumnAutoEmergency = 'auto_emergency',
        ColumnAutoEmergencyThreshold = 'auto_emergency_threshold',
        ColumnCreatedAt = 'created_at';

    public function __construct(
        private Explorer $database,
    ) {
    }

    public static function create(int $userId, Explorer $database): Nette\Database\Table\ActiveRow
    {
        return $database->table(self::TableName)
            ->insert([
                self::ColumnUserId => $userId
            ]);
    }

    public function update(int $userId, array $data): int
    {
        if (!$this->getByUserId($userId)) {
            self::create($userId, $this->database);
        }
        return $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId)
            ->update($data);
    }

    public function getByUserId(int $userId): ?ActiveRow
    {
        return $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId)
            ->fetch();
    }
}
