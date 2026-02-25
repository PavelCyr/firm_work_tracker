<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;

final class ClientSettingFacade
{
    private const
        TableName = 'client_setting',
        ColumnId = 'id',
        ColumnClientId = 'client_id',
        ColumnHasIco = 'has_ico',
        ColumnHasDic = 'has_dic',
        ColumnIco = 'ico',
        ColumnDic = 'dic',
        ColumnIncludeInEmergencies = 'include_in_emergencies';

    public function __construct(
        private Explorer $database,
    ) {
    }

    public function getByClientId(int $clientId): ?Nette\Database\Table\ActiveRow
    {
        return $this->database->table(self::TableName)
            ->where(self::ColumnClientId, $clientId)
            ->fetch();
    }

    public function create(int $clientId, array $data): void
    {
        $existing = $this->getByClientId($clientId);

        if ($existing) {
            $existing->update($data);
        } else {
            $data[self::ColumnClientId] = $clientId;
            $this->database->table(self::TableName)->insert($data);
        }
    }
}