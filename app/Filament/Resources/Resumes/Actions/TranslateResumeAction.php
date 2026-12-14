<?php

namespace App\Filament\Resources\Resumes\Actions;

use App\Enums\Language;
use App\Filament\Resources\Resumes\ResumeResource;
use App\Models\Resume;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;

class TranslateResumeAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'translate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Translate')
            ->modalDescription('Copies the last saved version of this resume. Unsaved changes are not included.')
            ->schema([
                Select::make('locale')
                    ->label('Language')
                    ->options(fn (Resume $record): array => collect(Language::cases())
                        ->reject(fn (Language $language): bool => $language === $record->locale)
                        ->mapWithKeys(fn (Language $language): array => [$language->value => $language->getLabel()])
                        ->all())
                    ->required(),
            ])
            ->action(function (Resume $record, array $data, Action $action): void {
                $translation = $record->duplicateAsTranslation(Language::from($data['locale']));

                $action->redirect(ResumeResource::getUrl('edit', ['record' => $translation]));
            });
    }
}
