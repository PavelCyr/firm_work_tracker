<?php

declare(strict_types=1);

namespace App\Model;

use Nette;
use Nette\Database\Table\ActiveRow;
use Nette\Security\Passwords;
use App\Model\UserSettingFacade;


/**
 * Manages user-related operations such as authentication and adding new users.
 */
final class UserFacade implements Nette\Security\Authenticator
{
	// Minimum password length requirement for users
	public const PasswordMinLength = 7;

	// Database table and column names
	private const
		TableName = 'user',
		ColumnId = 'id',
		ColumnName = 'username',
		ColumnPasswordHash = 'password_hash',
		ColumnEmail = 'email',
		ColumnRole = 'role',
		ColumnCreatedAt = 'created_at';

	// Dependency injection of database explorer and password utilities
	public function __construct(
		private Nette\Database\Explorer $database,
		private Passwords $passwords,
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

	/**
	 * Get latest users limited by specified number.
	 * @param int $limit
	 * @return Nette\Database\Table\Selection<Nette\Database\Table\ActiveRow>
	 */
	public function getLatestUsers(int $limit): Nette\Database\Table\Selection
	{
		return $this->database->table(self::TableName)
			->select(
				sprintf(
					'%s, %s, %s, %s',
					self::ColumnId,
					self::ColumnName,
					self::ColumnEmail,
					self::ColumnRole,
				)
			)
			->order(self::ColumnCreatedAt . ' DESC')
			->limit($limit);
	}

	/**
	 * Get all user info except password hashes.
	 */
	public function getAll(?int $limit = null, ?int $offset = null, ?string $query = null): Nette\Database\Table\Selection
	{
		// 1. Create the base selection with columns
		$selection = $this->database->table(self::TableName)
			->select(sprintf(
				'%s, %s, %s, %s, %s',
				self::ColumnId,
				self::ColumnName,
				self::ColumnEmail,
				self::ColumnRole,
				self::ColumnCreatedAt
			));

		// 2. Apply Search Filter (if query is provided)
		if ($query !== null && $query !== '') {
			// We use parentheses () in the WHERE clause to group the OR condition correctly
			// Syntax: WHERE (username LIKE ? OR email LIKE ?)
			$selection
				->where(self::ColumnName . ' LIKE ? OR ' . self::ColumnEmail . ' LIKE ?', "%$query%", "%$query%");
		}

		// 3. Apply Ordering
		$selection->order(self::ColumnId . ' DESC');

		// 4. Apply Pagination (if limit is set)
		if ($limit !== null) {
			// Nette handles $offset being null automatically (treats as 0)
			$selection->limit($limit, $offset);
		}

		return $selection;
	}

	/**
	 * Get a user by their ID, excluding the password hash.
	 */
	public function get(int $id): ?ActiveRow
	{
		return $this->database->table(self::TableName)
			->select(
				sprintf(
					'%s, %s, %s, %s',
					self::ColumnId,
					self::ColumnName,
					self::ColumnEmail,
					self::ColumnRole,
				)
			)
			->where(self::ColumnId, $id)
			->fetch();
	}

	// app/Model/UserFacade.php

	public function getPairs(string $key = self::ColumnId, string $value = self::ColumnName): array
	{
		return $this->database->table(self::TableName)
			->fetchPairs($key, $value);
	}

	public function searchUsers(string $query, ?int $limit = null, ?int $offset = null)
	{
		// 1. Create the base selection
		$selection = $this->database->table('user')
			->where(self::ColumnName . ' LIKE ? OR ' . self::ColumnEmail . ' LIKE ?', "%$query%", "%$query%")
			->order('id DESC'); // Essential for pagination stability!

		// 2. Apply Limit & Offset if provided
		if ($limit !== null) {
			$selection->limit($limit, $offset);
		}

		// 3. Fetch and return data
		return $selection->fetchAll();
	}

	/**
	 * Delete a user by their ID.
	 */
	public function delete(int $id): int
	{
		return $this->database->table(self::TableName)
			->where(self::ColumnId, $id)
			->delete();
	}

	/**
	 * Update a user's information.
	 */
	public function update(int $id, array $data): int
	{
		$updateData = [
			self::ColumnName => $data['username'],
			self::ColumnEmail => $data['email'],
			self::ColumnRole => $data['role'],
		];

		if (!empty($data['password'])) {
			$updateData[self::ColumnPasswordHash] = $this->passwords->hash($data['password']);
		}

		return $this->database->table(self::TableName)
			->where(self::ColumnId, $id)
			->update($updateData);
	}

	/**
	 * Counts users in database
	 * @return int
	 */
	public function countUsers(): int
	{
		return $this->database->table(self::TableName)->count();
	}

	public function countNewUsers(): int
	{
		return $this->database->table(self::TableName)
			->where(self::ColumnCreatedAt . ' >= ?', new \Datetime('-7 days'))
			->count();
	}

	/**
	 * Authenticate a user based on provided credentials.
	 * Throws an AuthenticationException if authentication fails.
	 */
	public function authenticate(string $username, string $password): Nette\Security\SimpleIdentity
	{
		// Fetch the user details from the database by username
		$user = $this->database->table(self::TableName)
			->where(self::ColumnName, $username)
			->fetch();

		// Authentication checks
		if (!$user) {
			throw new Nette\Security\AuthenticationException('Neplatná kombinace uživatelského jméno a hesla.', self::IdentityNotFound);

		} elseif (!$this->verifyPassword($user, $password)) {
			throw new Nette\Security\AuthenticationException('Neplatná kombinace uživatelského jméno a hesla.', self::InvalidCredential);
		}

		return $this->createIdentity($user);
	}


	public function verifyPassword(ActiveRow $user, string $password): bool
	{
		if (!$this->passwords->verify($password, $user[self::ColumnPasswordHash])) {
			return false;
		}

		if ($this->passwords->needsRehash($user[self::ColumnPasswordHash])) {
			$user->update([
				self::ColumnPasswordHash => $this->passwords->hash($password),
			]);
		}

		return true;
	}


	public function createIdentity(ActiveRow $user): Nette\Security\IIdentity
	{
		// Return user identity without the password hash
		$arr = $user->toArray();
		unset($arr[self::ColumnPasswordHash]);
		return new Nette\Security\SimpleIdentity($user[self::ColumnId], $user[self::ColumnRole], $arr);
	}


	/**
	 * Add a new user to the database.
	 * Throws a DuplicateNameException if the username is already taken.
	 */
	public function add(array $data): ActiveRow
	{
		// Validate the email format
		Nette\Utils\Validators::assert($data['email'], 'email');

		// Attempt to insert the new user into the database
		// if user is inserted, create default settings for the user via UserSettingFacade create(user_id)
		try {
			$user = $this->database->table(self::TableName)->insert([
				self::ColumnName => $data['username'],
				self::ColumnPasswordHash => $this->passwords->hash($data['password']),
				self::ColumnEmail => $data['email'],
				self::ColumnRole => $data['role'] ?? "user",
			]);
			UserSettingFacade::create($user->id, $this->database);
		} catch (Nette\Database\UniqueConstraintViolationException $e) {
			throw new DuplicateNameException("User with this username or email already exists.");
		} catch (\Exception $e) {
			throw $e;
		}
	}
}


/**
 * Custom exception for duplicate usernames.
 */
class DuplicateNameException extends \Exception
{
}
