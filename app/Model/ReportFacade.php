<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Explorer;

final class ReportFacade
{
    public function __construct(
        private Explorer $database,
    ) {
    }

    public function getAllByUser(int $userId): Nette\Database\Table\Selection
    {
        return $this->database->table('invoice')
            ->where('user_id', $userId)
            ->order('created_at DESC');
    }

    public function get(int $id): ?Nette\Database\Table\ActiveRow
    {
        return $this->database->table('invoice')->get($id);
    }

    public function add(array $data): Nette\Database\Table\ActiveRow
    {
        return $this->database->table('invoice')->insert($data);
    }

    public function delete(int $id): void
    {
        $this->database->table('invoice')->where('id', $id)->delete();
    }

    public function generateInvoiceNumber(int $userId): string
    {
        $year = date('Y');
        $count = $this->database->table('invoice')
            ->where('user_id', $userId)
            ->where('YEAR(created_at)', $year)
            ->count('*');

        $next = str_pad((string) ($count + 1), 3, '0', STR_PAD_LEFT);
        return "INV-{$year}-{$next}";
    }
}