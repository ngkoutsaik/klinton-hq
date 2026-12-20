<?php

namespace App\Filament\Resources\Resumes\Schemas;

use App\Enums\Language;
use App\Enums\LinkIcon;
use App\Enums\ResumeEntryType;
use App\Enums\SkillType;
use App\Models\Resume;
use App\Models\Skill;
use App\Rules\OnePublishedResumePerLanguage;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Date;

class ResumeForm
{
    public static function configure(Schema $schema): Schema
    {
        $workExperiences = self::getConfiguredRepeaterComponent('workExperiences', 1);
        $workSchema = self::getResumeEntrySchema(ResumeEntryType::WORK);
        $workSchema[] = Grid::make(1)->schema([
            TextInput::make('summary')->maxLength(255),
            self::getConfiguredRichEditorComponent('description'),
        ]);

        $workExperiences->schema($workSchema);

        $education = self::getConfiguredRepeaterComponent('education', 1);

        $education->schema(self::getResumeEntrySchema(ResumeEntryType::EDUCATION));

        $links = self::getConfiguredTableRepeaterComponent('links', [
            TableColumn::make('Title'),
            TableColumn::make('URL')->markAsRequired(),
            TableColumn::make('Icon'),
            self::getCheckboxTableColumn('New tab'),
        ]);
        $links->schema([
            TextInput::make('title'),
            TextInput::make('url')
                ->required()
                ->url()
                ->rule('url:http,https'),
            Select::make('icon')->options(LinkIcon::class)->default(LinkIcon::DEFAULT),
            Checkbox::make('open_in_new_tab'),
        ]);

        $extraInfo = self::getConfiguredTableRepeaterComponent('extraInfo', [
            TableColumn::make('Title')->markAsRequired(),
            TableColumn::make('Value')->markAsRequired(),
            self::getCheckboxTableColumn('Active'),
        ]);
        $extraInfo->schema([
            TextInput::make('title')->required(),
            TextInput::make('value')->required(),
            Checkbox::make('is_active'),
        ]);

        $skills = self::getConfiguredTableRepeaterComponent('resumeSkills', [
            TableColumn::make('Skill')->markAsRequired(),
            TableColumn::make('Type'),
            self::getCheckboxTableColumn('Active'),
        ])
            ->label('Skills')
            ->schema([
                Select::make('skill_id')
                    ->label('Skill')
                    ->relationship('skill', 'name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->distinct()
                    ->live()
                    ->createOptionForm(self::getSkillSchema())
                    ->editOptionForm(self::getSkillSchema()),
                TextEntry::make('type')
                    ->hiddenLabel()
                    ->state(fn (Get $get): ?string => Skill::find($get('skill_id'))?->type->getLabel()),
                Checkbox::make('is_active')->default(true),
            ]);

        $currentUser = auth()->user();
        $user = Section::make('Owner')->schema([
            TextInput::make('first_name')->required()->default($currentUser->first_name),
            TextInput::make('last_name')->required()->default($currentUser->last_name),
        ])
            ->columns(2)
            ->relationship('user');

        $resume = [
            Grid::make(2)->schema([
                TextInput::make('title')->required(),
                Select::make('locale')->label('Language')->options(Language::class)->default(Language::EN)->required()->disabledOn('edit'),
            ]),
            $user,
            self::getConfiguredRichEditorComponent('intro'),
            $skills,
            $extraInfo,
            $links,
            $workExperiences,
            $education,
            Grid::make(3)->schema([
                self::getPublishedCheckbox(),
                Checkbox::make('looking_for_role'),
            ]),
        ];

        return $schema->components($resume)->columns(1);
    }

    protected static function getPublishedCheckbox(): Checkbox
    {
        return Checkbox::make('published')
            ->rule(
                fn (Get $get, ?Resume $record): OnePublishedResumePerLanguage => new OnePublishedResumePerLanguage(
                    $get('locale'), $record
                )
            );
    }

    protected static function getConfiguredRichEditorComponent(string $label): RichEditor
    {
        return RichEditor::make($label)
            ->required()
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'strike', 'link'],
                ['h2', 'h3'],
                ['alignStart', 'alignCenter', 'alignEnd'],
                ['blockquote', 'codeBlock', 'bulletList', 'orderedList'],
                ['undo', 'redo'],
            ]);
    }

    protected static function getConfiguredRepeaterComponent(string $label, int $columns = 2): Repeater
    {
        return Repeater::make($label)
            ->relationship($label)
            ->columns($columns)
            ->reorderable(true)
            ->orderColumn('order')
            ->collapsible(true)
            ->collapsed(fn (string $operation): bool => $operation === 'edit');
    }

    /**
     * @param  array<TableColumn>  $columns
     */
    protected static function getConfiguredTableRepeaterComponent(string $label, array $columns): Repeater
    {
        return self::getConfiguredRepeaterComponent($label)
            ->table($columns)
            ->compact();
    }

    protected static function getCheckboxTableColumn(string $label): TableColumn
    {
        return TableColumn::make($label)->width('6rem');
    }

    /**
     * @return array<Component>
     */
    protected static function getResumeEntrySchema(ResumeEntryType $entryType): array
    {
        [$titleLabel, $organizationLabel] = match ($entryType) {
            ResumeEntryType::WORK => ['Role', 'Company'],
            ResumeEntryType::EDUCATION => ['Degree', 'Institution'],
        };

        return [
            Grid::make(2)->schema([
                TextInput::make('title')->label($titleLabel)->required(),
                TextInput::make('organization')->label($organizationLabel)->required(),
                TextInput::make('location')
                    ->required(),
                Checkbox::make('in_progress')->live(),
                Grid::make(2)->schema([
                    Select::make('start_month')->options(self::monthOptions()),
                    Select::make('start_year')
                        ->options(self::yearOptions())
                        ->searchable()
                        ->required(),
                ]),
                Grid::make(2)->schema([
                    Select::make('end_month')
                        ->options(self::monthOptions())
                        ->disabled(fn (Get $get): bool => (bool) $get('in_progress')),
                    Select::make('end_year')
                        ->options(self::yearOptions())
                        ->searchable()
                        ->rule('integer')
                        ->gte('start_year')
                        ->requiredWith('end_month')
                        ->required(fn (Get $get): bool => ! $get('in_progress'))
                        ->disabled(fn (Get $get): bool => (bool) $get('in_progress')),
                ]),
            ]),
        ];
    }

    /**
     * @return array<Component>
     */
    protected static function getSkillSchema(): array
    {
        return [
            TextInput::make('name')
                ->required()
                ->unique(),
            Select::make('type')->options(SkillType::class)->required(),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected static function monthOptions(): array
    {
        return collect(range(1, 12))
            ->mapWithKeys(fn (int $month): array => [$month => Date::create(2000, $month)->monthName])
            ->all();
    }

    /**
     * @return array<int, string>
     */
    protected static function yearOptions(): array
    {
        $years = range(Date::now()->year + 5, 2000);

        return array_combine($years, array_map(strval(...), $years));
    }
}
