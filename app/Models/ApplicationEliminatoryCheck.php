<?php

namespace App\Models;

use App\Support\EliminatoryProfileConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationEliminatoryCheck extends Model
{
    /**
     * Ženske labele (Prigovor i postojeći snapshoti). Polaritet kolona:
     * true = prolaz / razlog nije aktiviran; false = pad / razlog je aktiviran.
     */
    public const CRITERION_LABELS = [
        1 => 'Dostavljena su sva potrebna dokumenta?',
        2 => 'Dostavljen je Izvještaj o realizaciji biznis plana sa Finansijskim izvještajem (Obrasci 4 i 4a) i pratećom dokumentacijom (fakture i izvodi sa banke) za biznis plan koji je u prethodnom periodu finansiran ili djelimično finansiran iz budžeta Opštine?',
        3 => 'Biznis plan je vezan za prioritetne oblasti navedene u članu 11 Odluke?',
    ];

    public const NE_STAR_FOOTNOTE = '* Odgovor \'Ne\' predstavlja eliminatorni razlog. U slučaju utvrđenog najmanje jednog eliminatornog razloga, biznis plan se ne boduje, osim ako se u postupku po prigovoru otklone svi utvrđeni eliminatorni razlozi.';

    /**
     * Distinct stored value for youth criterion 2 only.
     * TINYINT already holds 2; historical 0/1 rows are not rewritten.
     */
    public const CRITERION_NOT_APPLICABLE = 2;

    public const CRITERION_NOT_APPLICABLE_LABEL = 'Nije primjenjivo – ranije nije koristio sredstva Opštine.';

    protected $fillable = [
        'application_id',
        'criterion_1',
        'criterion_2',
        'criterion_3',
        'note',
        'confirmed_at',
        'confirmed_by_commission_member_id',
        'confirmed_by_user_id',
        'confirmed_by_name',
    ];

    protected function casts(): array
    {
        return [
            'confirmed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function confirmedByCommissionMember(): BelongsTo
    {
        return $this->belongsTo(CommissionMember::class, 'confirmed_by_commission_member_id');
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by_user_id');
    }

    public function isConfirmed(): bool
    {
        return $this->confirmed_at !== null;
    }

    public function isConfirmedPass(): bool
    {
        return $this->isConfirmed()
            && $this->criterionIsTrue($this->criterion_1)
            && $this->criterionIsSatisfied($this->criterion_2)
            && $this->criterionIsTrue($this->criterion_3);
    }

    public function isConfirmedFail(): bool
    {
        return $this->isConfirmed() && $this->hasAnyFailCriterion();
    }

    public function hasAnyFailCriterion(): bool
    {
        return $this->activatedCriterionNumbers() !== [];
    }

    /**
     * Locked Obrazac 3 is the source of truth for which eliminatory reasons are active.
     *
     * @return list<int>
     */
    public function activatedCriterionNumbers(): array
    {
        $numbers = [];
        foreach ([1, 2, 3] as $number) {
            if ($this->criterionIsFalse($this->{"criterion_{$number}"})) {
                $numbers[] = $number;
            }
        }

        return $numbers;
    }

    public function profileConfig(): EliminatoryProfileConfig
    {
        $this->loadMissing('application.competition');

        return EliminatoryProfileConfig::for($this->application?->competition?->type);
    }

    /**
     * @return list<string>
     */
    public function failedCriterionLabels(): array
    {
        $failed = [];
        $labels = $this->profileConfig()->criteria;
        foreach ($this->activatedCriterionNumbers() as $number) {
            $failed[] = $labels[$number]['statement'];
        }

        return $failed;
    }

    /**
     * Null is not Da. New UI always writes explicit true/false.
     */
    public function criterionIsTrue(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1';
    }

    public function criterionIsFalse(mixed $value): bool
    {
        return $value === false || $value === 0 || $value === '0';
    }

    public function criterionIsNotApplicable(mixed $value): bool
    {
        return $value === self::CRITERION_NOT_APPLICABLE || $value === '2';
    }

    public function criterionIsSatisfied(mixed $value): bool
    {
        return $this->criterionIsTrue($value) || $this->criterionIsNotApplicable($value);
    }

    /**
     * Radio value for Obrazac 3. Null / unknown defaults to Da, matching the existing form.
     */
    public static function radioValueFromOldAndSaved(mixed $old, mixed $saved): string
    {
        if ($old !== null && $old !== '') {
            return (string) $old;
        }

        if ($saved === null) {
            return '1';
        }

        if ($saved === true || $saved === 1 || $saved === '1') {
            return '1';
        }

        if ($saved === false || $saved === 0 || $saved === '0') {
            return '0';
        }

        if ($saved === self::CRITERION_NOT_APPLICABLE || $saved === '2') {
            return (string) self::CRITERION_NOT_APPLICABLE;
        }

        return '1';
    }

    public static function storedValueFromRequest(mixed $value, bool $allowsNotApplicable): bool|int
    {
        if ($allowsNotApplicable && ($value === self::CRITERION_NOT_APPLICABLE || $value === '2')) {
            return self::CRITERION_NOT_APPLICABLE;
        }

        return $value === true || $value === 1 || $value === '1' || $value === 'true';
    }
}
