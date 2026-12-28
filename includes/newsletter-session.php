<?php

final class NewsletterSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private PDO $db;
    private ?string $lock = null;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->lock !== null) {
            $query = $this->db->prepare("SELECT RELEASE_LOCK(?)");
            $query->execute([$this->lock]);
            $this->lock = null;
        }
        return true;
    }

    public function read(string $id): string|false
    {
        $this->lock = "newsletter:" . substr(hash("sha256", $id), 0, 52);
        $query = $this->db->prepare("SELECT GET_LOCK(?, 10)");
        $query->execute([$this->lock]);
        if ((int) $query->fetchColumn() !== 1) {
            $this->lock = null;
            throw new RuntimeException("No se puede bloquear la sesión.");
        }
        $query = $this->db->prepare(
            "SELECT data FROM newsletter_sessions WHERE id = ? AND updated_at >= ?",
        );
        $query->execute([$id, time() - (int) ini_get("session.gc_maxlifetime")]);
        $data = $query->fetchColumn();
        return $data === false ? "" : $data;
    }

    public function write(string $id, string $data): bool
    {
        $query = $this->db->prepare(
            "INSERT INTO newsletter_sessions (id, data, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE data = VALUES(data), updated_at = VALUES(updated_at)",
        );
        return $query->execute([$id, $data, time()]);
    }

    public function destroy(string $id): bool
    {
        $query = $this->db->prepare("DELETE FROM newsletter_sessions WHERE id = ?");
        return $query->execute([$id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $query = $this->db->prepare("DELETE FROM newsletter_sessions WHERE updated_at < ?");
        $query->execute([time() - $max_lifetime]);
        return $query->rowCount();
    }

    public function validateId(string $id): bool
    {
        $query = $this->db->prepare(
            "SELECT 1 FROM newsletter_sessions WHERE id = ? AND updated_at >= ?",
        );
        $query->execute([$id, time() - (int) ini_get("session.gc_maxlifetime")]);
        return $query->fetchColumn() !== false;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }
}
