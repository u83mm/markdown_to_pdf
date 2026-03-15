<?php
declare(strict_types=1);

namespace Application\model\Entity;
final readonly class User
{
    public function __construct(
        public int $id,
        public string $user_name,
        public string $email,
        public string $password,
        public int $id_role,
        public ?string $role = null
    )
    {
    
    }
}
?>