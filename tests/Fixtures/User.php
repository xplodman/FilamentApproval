<?php

namespace Xplodman\FilamentApproval\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'users';

    protected $fillable = ['name', 'email'];

    protected $can = [];

    public function can($abilities, $arguments = []): bool
    {
        return in_array($abilities, $this->can, true);
    }

    public function allowAbility(string $ability): static
    {
        $this->can[] = $ability;

        return $this;
    }
}
