<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;
use Nette\Database\Table\Selection;
use Nette\Database\Table\ActiveRow;

/**
 * Manages client-related operations in database.
 */
final class ClientFacade
{

    // Database table and column names
    private const
        TableName = 'client',
        ColumnId = 'id',
        ColumnUserId = 'user_id',
        ColumnName = 'name',
        ColumnEmail = 'contact_email',
        ColumnPhone = 'phone_number',
        ColumnIco = 'ico',
        ColumnDic = 'dic',
        ColumnAddress = 'address',
        ColumnCreatedAt = 'created_at';

    /**
     * Constructor for clientFacade with dependency on Explorer
     * @param Nette\Database\Explorer $database
     */
    public function __construct(
        private Explorer $database,
    ) {
    }

    public static function getTableName(): string
    {
        return self::TableName;
    }
    public static function getColumnName(): string
    {
        return self::ColumnName;
    }

    public function searchClients(string $query, int $limit = null, int $offset = null)
    {
        $selection = $this->database->table(self::TableName)
            ->select(
                sprintf(
                    '%s, %s, %s, %s, %s, %s, %s',
                    self::ColumnId,
                    self::ColumnUserId,
                    self::ColumnName,
                    self::ColumnEmail,
                    self::ColumnPhone,
                    self::ColumnIco,
                    self::ColumnDic,
                    self::ColumnAddress,
                    self::ColumnCreatedAt,
                )
            );

        // Apply search filter
        if ($query !== '') {
            $selection
                ->where(self::ColumnName . ' LIKE ? OR ' . self::ColumnEmail . ' LIKE ?', "%$query%", "%$query%");
        }

        // Apply limit and offset if provided
        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Gets all client info's
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getAll(?int $limit = null, ?int $offset = null): Selection
    {
        $selection = $this->database->table(self::TableName)
            ->select(
                sprintf(
                    '%s, %s, %s, %s, %s, %s, %s',
                    self::ColumnId,
                    self::ColumnUserId,
                    self::ColumnName,
                    self::ColumnEmail,
                    self::ColumnPhone,
                    self::ColumnIco,
                    self::ColumnDic,
                    self::ColumnAddress,
                    self::ColumnCreatedAt,
                )
            )
            ->order(self::ColumnCreatedAt . ' DESC');

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Get client by id
     * @param int $id
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function get(int $id): ActiveRow|null
    {
        return $this->database->table(self::TableName)->get($id);
    }

    /**
     * Get client by UserId
     * @param int $id
     * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
     */
    public function getByUserId(int $id): Selection
    {
        return $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $id);
    }

    /**
     * Deletes client by Id and UserId
     * @param int $id
     * @param int $userId
     * @return int
     */
    public function delete(int $id): int
    {
        return $this->database->table(self::TableName)
            ->where([
                self::ColumnId => $id,
            ])
            ->delete();
    }

    /**
     * Updates client by Id and SuserId
     * @param int $id
     * @param string $userId
     * @param string $name
     * @param string $email
     * @param string $phone
     * @param string $address
     * @return int
     */
    public function update(int $id, array $data): int
    {
        return $this->database->table(self::TableName)
            ->where(
                [
                    self::ColumnId => $id,
                ]
            )
            ->update($data);
    }

    /**
     * Return count of clients in database
     * @return int
     */
    public function countClients(): int
    {
        return $this->database->table(self::TableName)->count();
    }

    /**
     * Count clients belonging to a specific user (for pagination).
     */
    public function countClientsByUser(int $userId, string $query = ''): int
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId);

        if ($query !== '') {
            $selection->whereOr([
                self::ColumnName . ' LIKE ?' => '%' . $query . '%',
                self::ColumnEmail . ' LIKE ?' => '%' . $query . '%',
            ]);
        }

        return $selection->count('*');
    }

    /**
     * Get all clients belonging to a specific user.
     */
    public function getAllByUser(int $userId, ?int $limit = null, ?int $offset = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId)
            ->order(self::ColumnCreatedAt . ' DESC');

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Search clients belonging to a specific user.
     */
    public function searchClientsByUser(int $userId, string $query, ?int $limit = null, ?int $offset = null): Nette\Database\Table\Selection
    {
        $selection = $this->database->table(self::TableName)
            ->where(self::ColumnUserId, $userId)
            ->whereOr([
                self::ColumnName . ' LIKE ?' => '%' . $query . '%',
                self::ColumnEmail . ' LIKE ?' => '%' . $query . '%',
                self::ColumnIco . ' LIKE ?' => '%' . $query . '%',
                self::ColumnDic . ' LIKE ?' => '%' . $query . '%',
            ])
            ->order(self::ColumnCreatedAt . ' DESC');

        if ($limit !== null) {
            $selection->limit($limit, $offset);
        }

        return $selection;
    }

    /**
     * Adds new client into database
     * @param string $name
     * @param string $user_id
     * @param mixed $email
     * @param mixed $phone
     * @param mixed $address
     * @return array|bool|int|Nette\Database\Table\ActiveRow
     */
    public function add(array $data): ActiveRow|array|bool|int
    {
        return $this->database->table(self::TableName)
            ->insert($data);
    }

    /**
     * Get key-value pairs (e.g., for select boxes).
     * Default returns [id => name].
     */
    public function getPairs(string $key = self::ColumnId, string $value = self::ColumnName): array
    {
        return $this->database->table(self::TableName)
            ->fetchPairs($key, $value);
    }
}