<?php

namespace App\Filament\Pages;

use App\Filament\Forms\PartnerFields;
use App\Models\SiteSetting;
use App\Models\Term;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Admin → Site settings: every site-wide text, link, menu, page section and setting of the
 * public site. Saved as one record (site_settings); the site reads it through App\Support\Site.
 * Texts may use placeholders where noted: :college (college name), :short (short name), :count, :year.
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Site';

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?int $navigationSort = 1;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage_academics') ?? false;
    }

    public function mount(): void
    {
        // Links saved before tabs had short names (?tab=global-engagement::data::tab) open the same tab.
        if (str_contains((string) request()->query('tab'), '::')) {
            $this->redirect(static::getUrl(['tab' => Str::before(request()->query('tab'), '::')]));

            return;
        }

        $data = SiteSetting::query()->first()?->data ?? [];
        // Accreditation and rankings saved before the "Show on" switches existed are shown on both sites.
        foreach ($data['recognitions']['items'] ?? [] as $i => $item) {
            $data['recognitions']['items'][$i] = $item + ['show_academics' => true, 'show_global' => true];
        }
        $this->form->fill($data);
    }

    public function save(): void
    {
        $setting = SiteSetting::query()->firstOrNew();
        // Keep keys this form does not show (e.g. settings added by a later update), at every level.
        $setting->data = self::keepHidden($setting->data ?? [], $this->form->getState());
        $setting->save();

        Notification::make()->title('Site settings saved. The website is updated.')->success()->send();
    }

    /**
     * The form's values over the saved ones: groups are merged key by key, so a key the form does not show (such as
     * recognitions.labels) is kept; lists (repeaters) are replaced whole, so removed items stay removed.
     */
    public static function keepHidden(array $saved, array $form): array
    {
        foreach ($form as $key => $value) {
            $saved[$key] = is_array($value) && ! array_is_list($value) && is_array($saved[$key] ?? null) && ! array_is_list($saved[$key])
                ? self::keepHidden($saved[$key], $value)
                : $value;
        }

        return $saved;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s'])])->sticky(),
                ]),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        // $table: one row per link; the column headings show the field names, screen readers still get each label.
        $links = fn (string $name, string $label, bool $table = false) => Repeater::make($name)->label($label)
            ->schema([TextInput::make('label')->required()->hiddenLabel($table), TextInput::make('url')->required()->label('Link')->placeholder('/programs or https://...')->hiddenLabel($table)])
            ->columns(2)->reorderable()->collapsible()->defaultItems(0)->itemLabel(fn (array $state) => $state['label'] ?? null);

        $placeholders = 'Placeholders: :college = college name, :short = short name (or full name).';

        return $schema->statePath('data')->components([
            // All nine tabs visible: the bar wraps to a second line instead of hiding tabs off to the side.
            Tabs::make()->persistTabInQueryString()->extraAttributes(['class' => 'uls-settings-tabs'])->tabs(self::shortKeys([
                Tab::make('General')->icon(Heroicon::OutlinedBuildingOffice2)->schema([
                    Section::make('University and contact')->columns(2)->schema([
                        TextInput::make('contact.site_name')->label('Site name')->required()->helperText('Browser tabs and search results.'),
                        FileUpload::make('contact.logo')->label('Seal / logo')
                            ->image()->disk('public')->directory('site')->visibility('public')->maxSize(1024)
                            ->helperText('Square image, shown in the header, footer and admin. Empty: the bundled ULS seal.'),
                        TextInput::make('contact.university_name')->label('University (legal name)')->required(),
                        TextInput::make('contact.university_short_name')->label('University (short name)'),
                        TextInput::make('contact.address')->label('Address'),
                        TextInput::make('contact.phone')->label('Phone'),
                        TextInput::make('contact.email')->label('Email')->email(),
                        TextInput::make('contact.main_site_url')->label('Main university website')->url(),
                        TextInput::make('contact.enroll_url')->label('Online enrollment link')->url(),
                        TextInput::make('contact.admission_url')->label('Admission requirements link')->url(),
                    ]),
                    Section::make('Screen reader labels')->collapsed()->schema([
                        KeyValue::make('a11y')->hiddenLabel()->keyLabel('Where')->valueLabel('Text')->addable(false)->deletable(false)->editableKeys(false),
                    ]),
                    Section::make('Search engines')->columns(2)->schema([
                        TextInput::make('seo.organization_address')->label('Address shown to search engines'),
                        Textarea::make('seo.default_description')->label('Default page description')->rows(2)->maxLength(300),
                    ]),
                ]),

                Tab::make('Header and footer')->icon(Heroicon::OutlinedBars3)->schema([
                    Section::make('Header')->columns(2)->schema([
                        TextInput::make('header.topbar_link_label')->label('Top bar link to the main website'),
                        Toggle::make('header.show_contact')->label('Show address and phone in the top bar')->inline(false),
                        TextInput::make('header.brand_label')->label('Label next to the logo'),
                        TextInput::make('header.colleges_menu_label')->label('Offerings menu label')->helperText('Lists every published college, the Graduate School and Basic Education automatically, grouped by level in the order of the Colleges list. Empty: hide the menu.'),
                        TextInput::make('header.search_placeholder')->label('Search box hint')->helperText('Empty: hide the search box.'),
                        TextInput::make('header.enroll_label')->label('Enroll button')->helperText('Links to the online enrollment link. Empty: hide.'),
                        TextInput::make('header.back_to_top')->label('Back-to-top button (screen readers)'),
                        KeyValue::make('header.offerings_headings')->label('Offerings group headings')->keyLabel('Level key (Lists and categories, Levels)')->valueLabel('Heading')
                            ->helperText('Shown over a level with more than one unit, such as the colleges. No heading: the level\'s name.')->columnSpanFull(),
                        $links('header.menu', 'Menu links')->columnSpanFull(),
                    ]),
                    Section::make('Footer')->schema([
                        Textarea::make('footer.about')->label('About text')->rows(2),
                        TextInput::make('footer.colleges_heading')->label('Heading of the colleges column')->helperText('Empty: hide the column.'),
                        Repeater::make('footer.columns')->label('Link columns')
                            ->schema([TextInput::make('heading')->required(), $links('links', 'Links')])
                            ->reorderable()->collapsible()->defaultItems(0)->itemLabel(fn (array $state) => $state['heading'] ?? null),
                        TextInput::make('footer.copyright')->label('Copyright line')->helperText(':year = current year.'),
                    ]),
                ]),

                Tab::make('Home page')->icon(Heroicon::OutlinedHome)->schema([
                    Section::make('Top of the page')->columns(2)->schema([
                        TextInput::make('home.meta_title')->label('Browser tab title'),
                        Textarea::make('home.meta_description')->label('Search engine description')->rows(2)->maxLength(300),
                        TextInput::make('home.kicker')->label('Small label above the title'),
                        TextInput::make('home.headline')->label('Title')->required()->columnSpanFull(),
                        Textarea::make('home.lead')->label('Introduction')->rows(3)->columnSpanFull(),
                        TextInput::make('home.search_label')->label('Search box label (screen readers)'),
                        TextInput::make('home.search_placeholder')->label('Search box hint'),
                        TextInput::make('home.search_button')->label('Search button'),
                        TextInput::make('home.college_card_link')->label('College card link text'),
                        $links('home.quick_links', 'Quick links under the search box')->columnSpanFull(),
                        ...self::heroPhoto('home.hero_image', 'home.hero_image_alt', 'home.hero_image_position'),
                    ]),
                    Section::make('Numbers')->description('Counted live from the database.')->schema([
                        Repeater::make('home.stats')->hiddenLabel()
                            ->schema([
                                Select::make('metric')->options(fn () => self::homeMetrics())->required(),
                                TextInput::make('label')->required(),
                                Toggle::make('enabled')->default(true)->inline(false),
                            ])
                            ->columns(3)->reorderable()->defaultItems(0)->addActionLabel('Add number')
                            ->itemLabel(fn (array $state) => $state['label'] ?? null),
                    ]),
                    Section::make('Sections')->description('Drag to reorder; switch off to hide.')->schema([
                        self::sections('home.sections', [
                            'stats' => 'Numbers', 'colleges' => 'Colleges', 'featured' => 'Featured programs',
                            'recognitions' => 'Accreditation and rankings', 'news' => 'News and events', 'cta' => 'Enrollment call to action',
                        ], links: ['colleges', 'featured', 'news'], counts: ['featured', 'news', 'recognitions']),
                    ]),
                ]),

                Tab::make('Accreditation and rankings')->icon(Heroicon::OutlinedTrophy)->schema([
                    Section::make('University-wide accreditation and rankings')
                        ->description('Choose where each entry appears. Academics: the home page and the Accreditation section of every college page. Global: the Accreditation and rankings section of the Global page. Turn each section on or off, and reorder it, under Home page → Sections and Global engagement → Sections. Program accreditations are added on each program.')
                        ->schema([
                            Repeater::make('recognitions.items')->hiddenLabel()
                                ->schema([
                                    TextInput::make('name')->label('Short name')->required()->placeholder('e.g. PACUCOA'),
                                    TextInput::make('full_name')->label('Full name'),
                                    TextInput::make('result')->label('Our result')->placeholder('e.g. Level III accredited: 12 programs')
                                        ->helperText('The University\'s level, rank or award. Shown in bold.'),
                                    TextInput::make('year')->label('Year')->maxLength(20),
                                    Textarea::make('description')->label('Description')->rows(2)->columnSpanFull(),
                                    TextInput::make('url')->label('Link')->url(),
                                    FileUpload::make('logo')->label('Logo')
                                        ->image()->disk('public')->directory('recognitions')->visibility('public')->maxSize(1024),
                                    // Entries saved before these switches existed are switched on when the page loads (mount).
                                    Toggle::make('show_academics')->label('Show on Academics')->default(true)->inline(false),
                                    Toggle::make('show_global')->label('Show on Global')->default(true)->inline(false),
                                ])
                                ->columns(2)->reorderable()->collapsible()->defaultItems(0)->addActionLabel('Add accreditation or ranking')
                                ->itemLabel(fn (array $state) => $state['name'] ?? null),
                        ]),
                    Section::make('Labels')->collapsed()->schema([
                        KeyValue::make('recognitions.labels')->hiddenLabel()
                            ->helperText('more: the link under an entry that has a link. :name = the entry\'s short name. Leave it empty to hide these links.')
                            ->addable(false)->deletable(false)->editableKeys(false),
                    ]),
                ]),

                Tab::make('College pages')->icon(Heroicon::OutlinedBuildingLibrary)->schema([
                    Section::make('Numbers')->description('Counted live for each college.')->schema([
                        Repeater::make('college.stats')->hiddenLabel()
                            ->schema([
                                Select::make('metric')->options([
                                    'programs' => 'Published programs', 'partners' => 'Partner institutions',
                                    'sdgs' => 'SDGs supported', 'stories' => 'Published stories', 'faculty' => 'Faculty profiles',
                                ])->required(),
                                TextInput::make('label')->required(),
                                Toggle::make('enabled')->default(true)->inline(false),
                            ])
                            ->columns(3)->reorderable()->defaultItems(0)->addActionLabel('Add number')
                            ->itemLabel(fn (array $state) => $state['label'] ?? null),
                    ]),
                    Section::make('Sections')->description('Same order and headings for every college. '.$placeholders.' Sections without content are skipped for that college.')->schema([
                        self::sections('college.sections', [
                            'about' => 'About: vision, mission, goals, video', 'programs' => 'Programs', 'research' => 'Research cluster',
                            'partners' => 'Partners and linkages', 'accreditation' => 'Accreditation and recognition',
                            'students' => 'For students', 'extension' => 'Extension projects',
                            'faculty' => 'Faculty', 'resources' => 'Facilities and documents', 'news' => 'News and events',
                        ], withNav: true),
                    ]),
                    Section::make('Labels and buttons')->description($placeholders.' :count = number.')->collapsed()->schema([
                        KeyValue::make('college.labels')->hiddenLabel()->keyLabel('Where')->valueLabel('Text')->addable(false)->deletable(false)->editableKeys(false),
                    ]),
                ]),

                Tab::make('Program pages')->icon(Heroicon::OutlinedAcademicCap)->schema([
                    Section::make('Sections')->description('Drag to reorder; switch off to hide on every program page.')->schema([
                        self::sections('program.sections', [
                            'overview' => 'Overview', 'objectives' => 'Objectives', 'curriculum' => 'Curriculum', 'careers' => 'Careers',
                            'admission' => 'Admission', 'accreditation' => 'Accreditation', 'faqs' => 'FAQs',
                        ], withNav: true, withKicker: false),
                    ]),
                    Section::make('Labels and buttons')->description($placeholders)->collapsed()->schema([
                        KeyValue::make('program.labels')->hiddenLabel()->keyLabel('Where')->valueLabel('Text')->addable(false)->deletable(false)->editableKeys(false),
                    ]),
                    Section::make('Department pages')->collapsed()->schema([
                        KeyValue::make('department.labels')->hiddenLabel()->keyLabel('Where')->valueLabel('Text')->addable(false)->deletable(false)->editableKeys(false),
                    ]),
                ]),

                Tab::make('Finder, news, error pages')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                    Section::make('Program finder')->columns(2)->schema([
                        TextInput::make('finder.meta_title')->label('Browser tab title'),
                        TextInput::make('finder.heading')->label('Title'),
                        TextInput::make('finder.kicker')->label('Small label above the title'),
                        TextInput::make('finder.per_page')->label('Programs per page')->numeric()->minValue(6)->maxValue(96),
                        Textarea::make('finder.meta_description')->label('Search engine description')->rows(2)->columnSpanFull(),
                        KeyValue::make('finder.labels')->label('Labels')->addable(false)->deletable(false)->editableKeys(false)->columnSpanFull(),
                    ]),
                    Section::make('News page')->columns(2)->schema([
                        TextInput::make('news.meta_title')->label('Browser tab title'),
                        TextInput::make('news.heading')->label('Title'),
                        Textarea::make('news.intro')->label('Introduction')->rows(2),
                        TextInput::make('news.per_page')->label('Stories per page')->numeric()->minValue(3)->maxValue(48),
                        KeyValue::make('news.labels')->label('Labels')->addable(false)->deletable(false)->editableKeys(false)->columnSpanFull(),
                    ]),
                    Section::make('Enrollment call to action')->description('Closes the home, college and program pages.')->columns(2)->schema([
                        TextInput::make('cta.kicker')->label('Small label'),
                        TextInput::make('cta.heading')->label('Heading'),
                        Textarea::make('cta.text')->label('Text')->rows(2)->columnSpanFull(),
                        TextInput::make('cta.primary_label')->label('Main button'),
                        TextInput::make('cta.primary_url')->label('Main button link'),
                        TextInput::make('cta.secondary_label')->label('Second button'),
                        TextInput::make('cta.secondary_url')->label('Second button link'),
                    ]),
                    Section::make('Page not found')->columns(2)->schema([
                        TextInput::make('not_found.kicker')->label('Small label'),
                        TextInput::make('not_found.heading')->label('Heading'),
                        Textarea::make('not_found.text')->label('Text')->rows(2)->columnSpanFull(),
                        TextInput::make('not_found.primary_label')->label('Button to the program finder'),
                        TextInput::make('not_found.secondary_label')->label('Button to the home page'),
                    ]),
                    Section::make('Other error pages')
                        ->description('Shown when a page fails to load (500), during maintenance (503), when a form has expired (419) and after too many requests (429).')
                        ->collapsed()->columns(3)->schema([
                            ...collect(['server' => 'Server error (500)', 'maintenance' => 'Maintenance (503)', 'expired' => 'Form expired (419)', 'too_many' => 'Too many requests (429)'])
                                ->flatMap(fn (string $name, string $key) => [
                                    TextInput::make("errors.$key.kicker")->label("$name: small label"),
                                    TextInput::make("errors.$key.heading")->label("$name: heading"),
                                    Textarea::make("errors.$key.text")->label("$name: text")->rows(2),
                                ])->all(),
                            TextInput::make('errors.labels.retry')->label('Button to load the page again'),
                            TextInput::make('errors.labels.home')->label('Button to the home page'),
                            TextInput::make('errors.labels.reference')->label('Error reference (500)')->helperText(':reference = a code also written in the error log.'),
                        ]),
                ]),

                Tab::make('Global engagement')->icon(Heroicon::OutlinedLink)->schema([
                    // One part at a time instead of one very long page; the open part is kept in the address (&part=...).
                    Tabs::make('Global engagement parts')->persistTabInQueryString('part')->contained(false)
                        ->extraAttributes(['class' => 'uls-settings-tabs'])->tabs(self::shortKeys([
                        Tab::make('Partners')->icon(Heroicon::OutlinedBuildingLibrary)->schema([
                            Section::make('University-wide partners')
                                ->description("Partners not tied to one college. College partners are edited on each college's page and appear here automatically.")
                                ->schema([PartnerFields::repeater('global.partners', 'Partners')]),
                        ]),
                        Tab::make('Menu and search')->icon(Heroicon::OutlinedBars3)->schema([
                            Section::make('Site and menu')
                                ->description(fn () => 'Address: '.route('global.home').(config('app.global_domain') ? '' : '. Set GLOBAL_DOMAIN in .env to serve it on its own subdomain.'))
                                ->columns(2)->schema([
                                    TextInput::make('global.brand_label')->label('Name next to the logo'),
                                    TextInput::make('global.meta_title')->label('Browser tab title'),
                                    Textarea::make('global.meta_description')->label('Search engine description')->rows(2)->maxLength(300)->columnSpanFull(),
                                    $links('global.menu', 'Menu links', table: true)
                                        ->helperText('#about, #partners, #opportunities and #stories jump to those sections of the page.')
                                        ->table([TableColumn::make('Label')->markAsRequired(), TableColumn::make('Link')->markAsRequired()])
                                        ->addActionLabel('Add menu link')->columnSpanFull(),
                                    TextInput::make('global.menu_button')->label('Menu button (jumps to the inquiry form)'),
                                ]),
                        ]),
                        Tab::make('Top of the page')->icon(Heroicon::OutlinedPhoto)->schema([
                            Section::make('Top of the page')->columns(2)->schema([
                                TextInput::make('global.hero.kicker')->label('Small label above the title'),
                                TextInput::make('global.hero.heading')->label('Title'),
                                TextInput::make('global.hero.heading_accent')->label('Second line of the title (italic)'),
                                Textarea::make('global.hero.intro')->label('Introduction')->rows(2)->columnSpanFull(),
                                TextInput::make('global.hero.primary_label')->label('Button to the partners'),
                                TextInput::make('global.hero.secondary_label')->label('Button to the inquiry form'),
                                ...self::heroPhoto('global.hero.image', 'global.hero.image_alt', 'global.hero.image_position'),
                            ]),
                        ]),
                        Tab::make('Sections')->icon(Heroicon::OutlinedQueueList)->schema([
                            Section::make('Sections')->description('Drag to reorder; switch off to hide.')->schema([
                                self::sections('global.sections', [
                                    'pathways' => 'Ways to work with us', 'about' => 'About', 'partners' => 'Partners',
                                    'opportunities' => 'Opportunities', 'sdg' => 'Partnerships for the Goals (SDG 17)',
                                    'recognitions' => 'Accreditation and rankings', 'stories' => 'Stories', 'faq' => 'Questions', 'connect' => 'Inquiry form',
                                ], links: ['stories'], counts: ['recognitions', 'stories']),
                            ]),
                        ]),
                        Tab::make('Section content')->icon(Heroicon::OutlinedDocumentText)->schema([
                            Section::make('Ways to work with us')->schema([
                                Repeater::make('global.pathways')->hiddenLabel()
                                    ->schema([TextInput::make('title')->required(), Textarea::make('text')->rows(2)])
                                    ->columns(2)->reorderable()->defaultItems(0)->collapsible()->collapsed()->addActionLabel('Add card')
                                    ->itemLabel(fn (array $state) => $state['title'] ?? null),
                            ]),
                            Section::make('About and partners')->schema([
                                Textarea::make('global.about')->label('About (blank line between paragraphs)')->rows(6),
                                Textarea::make('global.partners_intro')->label('Partners introduction')->rows(2),
                            ]),
                            Section::make('Opportunities')->columns(2)->schema([
                                Repeater::make('global.opportunities')->label('Cards')
                                    ->schema([TextInput::make('title')->required(), Textarea::make('text')->rows(2)])
                                    ->columns(2)->reorderable()->defaultItems(0)->collapsible()->collapsed()->addActionLabel('Add card')
                                    ->itemLabel(fn (array $state) => $state['title'] ?? null)->columnSpanFull(),
                                TextInput::make('global.exchange_heading')->label('Exchange panel heading'),
                                Textarea::make('global.exchange_note')->label('Exchange panel note')->rows(2),
                                Repeater::make('global.exchange_items')->label('Exchange panel items')->simple(TextInput::make('text')->required())
                                    ->reorderable()->defaultItems(0)->addActionLabel('Add item')->columnSpanFull(),
                            ]),
                            Section::make('Partnerships for the Goals and stories')->schema([
                                Textarea::make('global.sdg_text')->label('Partnerships for the Goals text')->rows(3),
                                Select::make('global.story_categories')->label('Stories: news categories to show')->multiple()
                                    ->options(fn () => Term::options('news_category'))->helperText('Empty: all news.'),
                            ]),
                        ]),
                        Tab::make('Questions and inquiries')->icon(Heroicon::OutlinedChatBubbleLeftRight)->schema([
                            Section::make('Questions')->schema([
                                Repeater::make('global.faq')->hiddenLabel()
                                    ->schema([TextInput::make('question')->required(), Textarea::make('answer')->rows(3)->required()])
                                    ->reorderable()->defaultItems(0)->collapsible()->collapsed()->addActionLabel('Add question')
                                    ->itemLabel(fn (array $state) => $state['question'] ?? null),
                            ]),
                            Section::make('Inquiry form')->schema([
                                Textarea::make('global.connect_text')->label('Introduction')->rows(2),
                                KeyValue::make('global.interests')->label('Areas of interest')->keyLabel('Code (saved with inquiries)')->valueLabel('Shown as')
                                    ->addActionLabel('Add area'),
                            ]),
                        ]),
                        Tab::make('Labels')->icon(Heroicon::OutlinedTag)->schema([
                            Section::make('Labels')->description('Small texts on the Global page. Placeholders: :shown and :count.')->schema([
                                KeyValue::make('global.labels')->hiddenLabel()->addable(false)->deletable(false)->editableKeys(false),
                            ]),
                        ]),
                    ])),
                ]),

                Tab::make('SDG pages')->icon(Heroicon::OutlinedGlobeAlt)->schema([
                    Section::make('SDG report (/sdgs) and goal pages (/sdgs/1 to /sdgs/17)')
                        ->description('Goal names, colors and aims are edited in Lists and categories → Sustainable Development Goals. Counts come from stories tagged with SDGs and the extension projects on college pages.')
                        ->columns(2)->schema([
                            TextInput::make('sdgs.meta_title')->label('Browser tab title'),
                            TextInput::make('sdgs.kicker')->label('Small label above the title'),
                            TextInput::make('sdgs.heading')->label('Title')->columnSpanFull(),
                            Textarea::make('sdgs.intro')->label('Introduction')->rows(2)->columnSpanFull(),
                            TextInput::make('sdgs.report_label')->label('Report button')->helperText('E.g. "Read the SDG Report". Empty: no button.'),
                            TextInput::make('sdgs.report_url')->label('Report link')->placeholder('https://... or /storage/...'),
                            KeyValue::make('sdgs.labels')->label('Labels')->helperText('Placeholders: :number and :goal (goal number and name), :count.')
                                ->addable(false)->deletable(false)->editableKeys(false)->columnSpanFull(),
                        ]),
                ]),

                Tab::make('Admin and performance')->icon(Heroicon::OutlinedBolt)->schema([
                    Section::make('Admin panel')->columns(2)->schema([
                        TextInput::make('admin.brand_name')->label('Name in the admin header'),
                        TextInput::make('admin.badge')->label('Badge next to the logo'),
                        TextInput::make('admin.login_subheading')->label('Text on the sign-in page'),
                    ]),
                    Section::make('Performance')->columns(2)->schema([
                        TextInput::make('performance.page_cache_minutes')->label('Keep public pages ready for (minutes)')->numeric()->minValue(0)->maxValue(1440)
                            ->helperText('Pages are rebuilt immediately after any admin change anyway. 0 = never keep.'),
                        TextInput::make('performance.vitals_sample_rate')->label('Speed measurements: % of visits')->numeric()->minValue(0)->maxValue(100)
                            ->helperText('Share of visits that report loading speed (Core Web Vitals) to the dashboard. 0 = off.'),
                    ]),
                ]),
            ])),
        ]);
    }

    /**
     * Tabs named in the address by their title alone (?tab=global-engagement), not Filament's longer default
     * (?tab=global-engagement::data::tab).
     */
    private static function shortKeys(array $tabs): array
    {
        return array_map(fn (Tab $tab) => $tab->key(Str::slug($tab->getLabel()), isInheritable: false), $tabs);
    }

    /**
     * Fixed list of page sections: reorder, switch on/off, edit headings. Sections cannot be added or removed.
     * Shown as a table, one row per section. $links: sections with a link button; $counts: sections that show a
     * number of items. Other rows leave those cells empty.
     */
    private static function sections(string $name, array $types, bool $withNav = false, bool $withKicker = true, array $links = [], array $counts = []): Repeater
    {
        $for = fn (array $only) => fn (Get $get) => in_array($get('type'), $only, true);

        $fields = array_filter([
            'Section' => Select::make('type')->options($types)->disabled()->dehydrated()->hiddenLabel(),
            'Shown' => Toggle::make('enabled')->hiddenLabel()->default(true),
            'In-page menu label' => $withNav ? TextInput::make('nav_label')->hiddenLabel() : null,
            'Small label' => $withKicker ? TextInput::make('kicker')->hiddenLabel() : null,
            'Heading' => TextInput::make('heading')->hiddenLabel(),
            'Link text' => $links ? TextInput::make('link_label')->hiddenLabel()->visible($for($links)) : null,
            'How many' => $counts ? TextInput::make('limit')->hiddenLabel()->numeric()->minValue(1)->maxValue(24)->visible($for($counts)) : null,
        ]);

        return Repeater::make($name)->hiddenLabel()
            ->schema(array_values($fields))
            // Fixed widths for the short cells; Heading takes the rest of the row.
            ->table(array_map(fn (string $label) => TableColumn::make($label)->width(match ($label) {
                'Section' => '13rem', 'Shown' => '4.5rem', 'Small label', 'In-page menu label' => '10rem',
                'Link text' => '9rem', 'How many' => '5.5rem', default => null,
            }), array_keys($fields)))
            ->reorderable()
            ->addable(false)
            ->deletable(false);
    }

    /**
     * Sidebar shortcuts straight to the tabs people look for elsewhere: Home page (under Site) and Global
     * engagement (partners and the Global page, under the Global engagement group). "Site settings" stays
     * highlighted for the other tabs only.
     */
    public const SHORTCUTS = ['home-page' => ['Home page', 'Site', Heroicon::OutlinedHome, 0],
        'global-engagement' => ['Partners and Global page', 'Global engagement', Heroicon::OutlinedGlobeAlt, 2]];

    public static function getNavigationItems(): array
    {
        $onSettings = fn () => request()->routeIs(static::getRouteName());

        $items = array_map(
            fn ($item) => $item->isActiveWhen(fn () => $onSettings() && ! array_key_exists((string) request()->query('tab'), self::SHORTCUTS)),
            parent::getNavigationItems(),
        );
        foreach (self::SHORTCUTS as $tab => [$label, $group, $icon, $sort]) {
            $items[] = \Filament\Navigation\NavigationItem::make($label)
                ->url(fn () => static::getUrl(['tab' => $tab]))
                ->icon($icon)->group($group)->sort($sort)
                ->isActiveWhen(fn () => $onSettings() && request()->query('tab') === $tab);
        }

        return $items;
    }

    /** Hero photo fields: the photo, its description for screen readers, and the part to keep when it is cropped. */
    private static function heroPhoto(string $image, string $alt, string $position): array
    {
        return [
            FileUpload::make($image)->label('Hero photo')
                ->image()->disk('public')->directory('site')->visibility('public')->maxSize(6144)
                ->helperText('Fills the whole banner behind the title, cropped to fit (never stretched). Landscape, at least 1920 × 1080 px. Empty: a placeholder with the university seal.'),
            TextInput::make($alt)->label('Hero photo description (screen readers)')
                ->helperText('What the photo shows, e.g. "Students on the university grounds". Leave empty if it is only decorative.'),
            Select::make($position)->label('Part of the photo to keep when cropped')
                ->options(['center' => 'Middle', 'top' => 'Top', 'bottom' => 'Bottom', 'left' => 'Left side', 'right' => 'Right side'])
                ->default('center')->selectablePlaceholder(false)
                ->helperText('Wide screens and phones show different parts of the photo; choose where the main subject is.'),
        ];
    }

    /** Home page numbers: fixed counts, plus "programs at level X" for every academic level. */
    public static function homeMetrics(): array
    {
        $metrics = ['colleges' => 'Published colleges and units', 'programs' => 'All published programs', 'accredited' => 'Accredited programs', 'faculty' => 'Faculty profiles'];
        foreach (Term::options('level') as $key => $label) {
            $metrics["level:$key"] = "$label programs";
        }

        return $metrics;
    }
}
