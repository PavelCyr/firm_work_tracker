<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;

final class WorkFacade
{

    private const
        TableName = 'work_log',
        ColumnId = 'id',
        ColumnUserId = 'user_id',
        ColumnClientId = 'client_id',
        ColumnDescription = 'description',
        ColumnStartTime = 'start_time',
        ColumnEndTime = 'end_time',
        ColumnCreatedAt = 'created_at';

    public function __construct(
        private Explorer $database,
    ) {
    }

    /**
     * Get work log by id
     * @param int $id
     * @return Nette\Database\Table\ActiveRow|null
     */
    public function get(int $id): ?Nette\Database\Table\ActiveRow
    {
        return $this->database->table(self::TableName)
            ->select(
                sprintf(
                    '%s, %s, %s, %s, %s, %s, %s',
                    self::ColumnId,
                    self::ColumnUserId,
                    self::ColumnClientId,
                    self::ColumnDescription,
                    self::ColumnStartTime,
                    self::ColumnEndTime,
                    self::ColumnCreatedAt,
                )
            )
            ->where(self::ColumnId, $id)
            ->fetch();
    }

    /**
     * Gets work logs by user's id
     * @param int $userId
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getByUserId(int $userId): Nette\Database\Table\Selection
    {
        return $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId);
    }

    /**
     * Gets work logs by user's id and client's id
     * @param int $userId
     * @param int $clientId
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getByUserClientId(int $userId, int $clientId): Nette\Database\Table\Selection
    {
        return $this->database->table(self::TableName)
            ->where([
                self::ColumnUserId => $userId,
                self::ColumnClientId => $clientId,
            ]);
    }

    /**
     * Counts work logs created today
     * @return int
     */
    public function countLogsToday(): int
    {
        $today = new \DateTimeImmutable('today');
        $tomorrow = $today->modify('+1 day');

        return $this->database->table(self::TableName)
            ->where(self::ColumnCreatedAt . ' >= ?', $today)
            ->where(self::ColumnCreatedAt . ' < ?', $tomorrow)
            ->count();
    }

    /**
     * Get logs between two dates
     * @param \DateTime $from
     * @param \DateTime $to
     * @return Nette\Database\Table\ActiveRow[]
     */
    public function getLogsBetween(\DateTime $from, \DateTime $to)
    {
        return $this->database->table(self::TableName)
            ->where(self::ColumnStartTime . ' >= ?', $from)
            ->where(self::ColumnStartTime . ' <= ?', $to)
            ->fetchAll();
    }


    public function getLatestLogs(int $limit = 3): Nette\Database\Table\Selection
    {
        return $this->database->table(self::TableName)
            ->order(self::ColumnStartTime . ' DESC')
            ->limit($limit);
    }

    /**
     * Get all work logs with pagination.
     */
    public function getAll(?int $limit = null, ?int $offset = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName)
            ->order(self::ColumnStartTime . ' DESC');

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Get key-value pairs (ID => Description). 
     * Rare for logs, but implemented as requested.
     */
    public function getPairs(string $key = self::ColumnId, string $value = self::ColumnDescription): array
    {
        return $this->database->table(self::TableName)
            ->fetchPairs($key, $value);
    }

    /**
     * Search logs by description, client name, or user name.
     */
    public function searchWork(string $query = '', ?int $limit = null, ?int $offset = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName);
        if ($query !== '') {
            // Nette Database allows linking tables with a colon (e.g., :client.name)
            $selection->whereOr([
                self::ColumnDescription . ' LIKE ?' => '%' . $query . '%',
                ClientFacade::getTableName() . '.' . ClientFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
                UserFacade::getTableName() . '.' . UserFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
            ]);
        }

        $selection->order(self::ColumnStartTime . ' DESC');
        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Count total work logs (optionally filtered by search query).
     */
    public function countWork(string $query = ''): int
    {
        $selection = $this->database->table(self::TableName);

        if ($query !== '') {
            $selection->whereOr([
                self::ColumnDescription . ' LIKE ?' => '%' . $query . '%',
                ClientFacade::getTableName() . '.' . ClientFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
                UserFacade::getTableName() . '.' . UserFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
            ]);
        }

        return $selection->count('*');
    }

    /**
     * Get all work logs for a specific user.
     */
    public function getAllByUser(int $userId, ?int $limit = null, ?int $offset = null, ?int $clientId = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::TableName . '.' . self::ColumnUserId, $userId)
            ->order(self::ColumnStartTime . ' DESC');

        if ($clientId) {
            $selection->where(self::TableName . '.' . self::ColumnClientId, $clientId);
        }

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Search within a specific user's logs.
     */
    public function searchWorkByUser(int $userId, string $query, ?int $limit = null, ?int $offset = null, ?int $clientId = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::TableName . '.' . self::ColumnUserId, $userId);

        if ($clientId) {
            $selection->where(self::TableName . '.' . self::ColumnClientId, $clientId);
        }

        if ($query !== '') {
            $selection->whereOr([
                self::ColumnDescription . ' LIKE ?' => '%' . $query . '%',
                ClientFacade::getTableName() . '.' . ClientFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
            ]);
        }

        $selection->order(self::ColumnStartTime . ' DESC');

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Count specific user's logs (for pagination).
     */
    public function countWorkByUser(int $userId, string $query = '', ?int $clientId = null): int
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::TableName . '.' . self::ColumnUserId, $userId);

        if ($clientId) {
            $selection->where(self::TableName . '.' . self::ColumnClientId, $clientId);
        }

        if ($query !== '') {
            $selection->whereOr([
                self::ColumnDescription . ' LIKE ?' => '%' . $query . '%',
                ClientFacade::getTableName() . '.' . ClientFacade::getColumnName() . ' LIKE ?' => '%' . $query . '%',
            ]);
        }

        return $selection->count('*');
    }

    /**
     * Add a new work log.
     */
    public function add(array $data): Nette\Database\Table\ActiveRow
    {
        // Ensure datetime strings are converted if needed, generally Nette handles generic arrays well
        return $this->database->table(self::TableName)->insert($data);
    }

    /**
     * Update an existing work log.
     */
    public function update(int $id, array $data): void
    {
        $this->database->table(self::TableName)
            ->where(self::ColumnId, $id)
            ->update($data);
    }

    /**
     * Delete a work log.
     */
    public function delete(int $id): void
    {
        $this->database->table(self::TableName)
            ->where(self::ColumnId, $id)
            ->delete();
    }

    /**
     * gets work logs for creating a report
     * @param int $userId
     * @param int $clientId
     * @param string $startDate
     * @param string $endDate
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getLogsForReport(int $userId, int $clientId, string $startDate, string $endDate): Nette\Database\Table\Selection
    {
        return $this->database->table('work_log')
            ->where('work_log.user_id', $userId)
            ->where('client_id', $clientId)
            ->where('DATE(start_time) >= ?', $startDate)
            ->where('DATE(start_time) <= ?', $endDate)
            ->order('start_time ASC');
    }
}