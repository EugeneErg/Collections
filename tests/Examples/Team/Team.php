<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Examples\Team;

use EugeneErg\Collections\Hashable;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;

enum Role: string
{
    case Admin = 'admin';
    case Editor = 'editor';
    case Viewer = 'viewer';
}

final readonly class Email implements Hashable
{
    public function __construct(public string $value) {}

    public function identity(): string
    {
        return strtolower($this->value);
    }
}

final readonly class Member
{
    /**
     * @param list<Role> $roles
     */
    public function __construct(public Email $email, public string $name, public array $roles, public bool $active = true) {}

    public function has(Role $role): bool
    {
        return \in_array($role, $this->roles, true);
    }
}

/**
 * @extends ImmutableList<Member>
 */
final readonly class Members extends ImmutableList
{
    protected const TYPE = Member::class;

    public function withRole(Role $role): self
    {
        return $this->filter(static fn(Member $member): bool => $member->has($role));
    }

    public function active(): self
    {
        return $this->filter(static fn(Member $member): bool => $member->active);
    }

    public function byEmail(): MembersByEmail
    {
        return MembersByEmail::fromIterable($this->keyBy(static fn(Member $member): Email => $member->email));
    }

    /**
     * @return ImmutableMap<Role, int<1, max>>
     */
    public function countByRole(): ImmutableMap
    {
        return $this
            ->flatMap(static fn(Member $member): array => $member->roles)
            ->countBy(static fn(Role $role): Role => $role);
    }
}

/**
 * @extends ImmutableMap<Email, Member>
 */
final readonly class MembersByEmail extends ImmutableMap
{
    protected const KEY_TYPE = Email::class;
    protected const VALUE_TYPE = Member::class;
}
