<?php

namespace App\Models;

use App\Contracts\HasAccess;
use App\Enums\BuildStatus;
use App\Enums\Currency;
use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use NotificationChannels\WebPush\HasPushSubscriptions;

#[Fillable(['name', 'username', 'email', 'email_verified_at', 'welcome_email_sent_at', 'password', 'password_set_at', 'password_setup_sent_at', 'username_changed_at', 'role', 'preferred_currency', 'country', 'banned_at', 'banned_reason', 'banned_by'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasPushSubscriptions, MustVerifyEmailTrait, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'welcome_email_sent_at' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'password_setup_sent_at' => 'datetime',
            'username_changed_at' => 'datetime',
            'role' => Role::class,
            'preferred_currency' => Currency::class,
            'banned_at' => 'datetime',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function hasPassword(): bool
    {
        return $this->password !== null;
    }

    public function requiresSecondFactor(): bool
    {
        return $this->role?->requiresSecondFactor() ?? false;
    }

    public function hasSecondFactor(): bool
    {
        return $this->hasEnabledTwoFactorAuthentication() || $this->hasPasskeysEnabled();
    }

    public function hasGoogleAccount(): bool
    {
        if ($this->relationLoaded('socialAccounts')) {
            return $this->socialAccounts->contains(fn (SocialAccount $account): bool => $account->provider === 'google');
        }

        return $this->socialAccounts()->where('provider', 'google')->exists();
    }

    /**
     * How the account signs in today. A Google account may later add a password.
     */
    public function signInMethod(): string
    {
        return match (true) {
            $this->hasGoogleAccount() && $this->hasPassword() => 'Google and password',
            $this->hasGoogleAccount() => 'Google',
            $this->hasPassword() => 'Email and password',
            default => 'No sign-in method',
        };
    }

    public function mentorApplication(): HasOne
    {
        return $this->hasOne(MentorApplication::class)->latestOfMany();
    }

    public function reviewedMentorApplications(): HasMany
    {
        return $this->hasMany(MentorApplication::class, 'reviewed_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function stepProgress(): HasMany
    {
        return $this->hasMany(StepProgress::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function playlists(): HasMany
    {
        return $this->hasMany(Playlist::class, 'owner_id');
    }

    public function pinnedBuilds(): BelongsToMany
    {
        return $this->belongsToMany(Build::class, 'build_pins')
            ->where('builds.status', '!=', BuildStatus::Suspended->value)
            ->withTimestamps()
            ->orderBy('build_pins.created_at');
    }

    public function personalPlaylists(): HasMany
    {
        return $this->hasMany(PersonalPlaylist::class)->latest();
    }

    public function bugReports(): HasMany
    {
        return $this->hasMany(BugReport::class)->latest();
    }

    public function builds(): HasMany
    {
        return $this->hasMany(Build::class, 'owner_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'owner_id');
    }

    public function bethConversations(): HasMany
    {
        return $this->hasMany(BethConversation::class);
    }

    public function paths(): HasMany
    {
        return $this->hasMany(Path::class, 'owner_id');
    }

    public function quizAttempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function aiGenerations(): HasMany
    {
        return $this->hasMany(AiGeneration::class);
    }

    public function showcases(): HasMany
    {
        return $this->hasMany(Showcase::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function passes(): HasMany
    {
        return $this->hasMany(Pass::class);
    }

    public function activePass(): ?Pass
    {
        return $this->passes()->active()->latest('ends_at')->first();
    }

    public function queuedPass(): ?Pass
    {
        return $this->passes()->queued()->orderBy('starts_at')->first();
    }

    public function hasActivePass(): bool
    {
        return $this->activePass() !== null;
    }

    public function publisherGuideAcknowledgement(): HasOne
    {
        return $this->hasOne(PublisherGuideAcknowledgement::class);
    }

    public function following(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function followers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function threads(): HasMany
    {
        return $this->hasMany(Thread::class);
    }

    public function threadPosts(): HasMany
    {
        return $this->hasMany(ThreadPost::class);
    }

    public function reportsMade(): HasMany
    {
        return $this->hasMany(Report::class, 'reporter_id');
    }

    public function isFollowing(User $user): bool
    {
        return $this->following()->whereKey($user->id)->exists();
    }

    public function canAccessContent(Model $content): bool
    {
        return app(HasAccess::class)->canAccessContent($this, $content);
    }

    public function canAccessStep(Step $step): bool
    {
        return app(HasAccess::class)->canAccessStep($this, $step);
    }

    public function hasRole(Role|string $role): bool
    {
        $role = $role instanceof Role ? $role : Role::from($role);

        return $this->role === $role;
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null;
    }

    public function canPublish(): bool
    {
        return ! $this->isBanned() && $this->role->canPublish();
    }

    public function isMentor(): bool
    {
        return $this->role === Role::Mentor;
    }

    public function isSuperadmin(): bool
    {
        return $this->role === Role::Superadmin;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->displayName())) ?: [];

        $initials = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : mb_strtoupper(mb_substr($this->username ?? 'P', 0, 1));
    }

    public function displayName(): string
    {
        return $this->isSuperadmin() ? 'Praxcamp Team' : $this->name;
    }

    public function displayUsername(): ?string
    {
        return $this->isSuperadmin() ? null : $this->username;
    }
}
