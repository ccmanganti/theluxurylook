<?php
namespace App\Filament\Support;

use Filament\Forms\Components\{FileUpload,Repeater,Select,TextInput,Textarea,Toggle};
use Filament\Schemas\Components\Section;

final class ProjectFields
{
    public static function details(): array
    {
        $sections=[
            Section::make('Project information')->description('The details visitors see before opening the gallery.')->schema([
                TextInput::make('title')->label('Project name')->required()->maxLength(250)
                    ->helperText('Your website address is generated automatically when you create a project. You do not need to enter a URL.'),
                TextInput::make('website_address')->label('Website address (automatic)')->readOnly()->dehydrated(false)
                    ->afterStateHydrated(function(TextInput $component,?\App\Models\Project $record):void{
                        $component->state($record?route('project.show',$record->slug):null);
                    })->visibleOn('edit')->helperText('Copy this address to share the project. Existing website addresses never change when you rename a project.'),
                Select::make('portfolio_category_id')->label('Portfolio category')->relationship('category','title')->searchable()->preload()->required(),
                TextInput::make('location')->label('Project location')->maxLength(250),
                Textarea::make('summary')->label('Short introduction')->rows(3)->columnSpanFull(),
                ContentFields::editor('story','projects/story')->label('Project story'),
            ])->columns(2)->columnSpanFull(),
            Section::make('Website placement')->schema([
                Toggle::make('featured')->label('Feature on homepage'),
                Toggle::make('builder_featured')->label('Feature for builders and agents'),
                TextInput::make('sort_order')->label('Display order')->numeric()->minValue(0)->default(0)->helperText('Smaller numbers appear first.'),
            ])->columns(3)->columnSpanFull(),
            ContentFields::publishing()->columnSpanFull(),ContentFields::seo()->columnSpanFull(),
            Section::make('Migration review details')->schema([
                TextInput::make('preview_title')->label('Temporary review title')->maxLength(250)->helperText('Visible only for unapproved projects before launch.'),
            ])->collapsed()->columnSpanFull(),
        ];
        return Workspace::tabs(['Overview'=>[$sections[0]],'Publishing'=>[$sections[1],$sections[2]],'Advanced'=>[$sections[3],$sections[4]]]);
    }
    public static function photos(): array
    {
        $sections=[
            Section::make('Cover photograph')->description('The first image on the project page and its portfolio card. An upload takes priority over an imported link.')->schema([
                ContentFields::photo('cover_upload','projects/covers','Choose or replace cover'),
                TextInput::make('cover_image')->label('Existing image URL (optional)')->url(),
                TextInput::make('seo_image_alt')->label('Describe the cover photo')->maxLength(250)->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
            Section::make('Gallery photographs')->description('Drop multiple photos into the first box. Wait until the uploads finish, then click Save changes. Drag photos to arrange them.')->schema([
                ContentFields::imageUpload('gallery_uploads','projects/gallery','Upload gallery photos')->multiple()
                    ->maxFiles(100)->appendFiles()->reorderable()->panelLayout('grid')->imagePreviewHeight('116')->extraAttributes(['class'=>'tll-gallery-upload'])->columnSpanFull()
                    ->helperText('JPG, PNG or WebP · Up to 100 photos, 30 MB each · Automatically resized. Wait for uploads to finish before saving.'),
            ])->columnSpanFull(),
            Section::make('Photos with captions and original links')->description('Individually described photos display before bulk uploads. Expand an item to edit it.')->schema([
                Repeater::make('gallery')->label('Individual photos with captions or existing URLs')->defaultItems(0)->schema([
                    ContentFields::photo('upload','projects/gallery')->requiredWithout('url'),
                    TextInput::make('url')->label('Or use an existing photo URL')->url()->requiredWithout('upload'),
                    TextInput::make('alt')->label('Image description (alt text)')->maxLength(250),
                    TextInput::make('caption')->label('Optional visible caption')->maxLength(250),
                ])->columns(2)->reorderable()->collapsible()->itemLabel(fn(array $state):?string=>$state['caption']??$state['alt']??null)->addActionLabel('Add photograph')->columnSpanFull()->collapsed(),
            ])->columnSpanFull(),
            Section::make('Temporary review imagery')->description('Illustrative photos are not verified client work and are never shown after launch.')->schema([
                Toggle::make('hide_preview_gallery')->label('Hide temporary review photos')->helperText('Leave an empty gallery empty instead of displaying illustrative images.'),
                TextInput::make('preview_cover_image')->label('Temporary cover URL')->url(),
                Repeater::make('preview_gallery')->label('Temporary gallery')->defaultItems(0)->schema([
                    TextInput::make('url')->label('Image URL')->url()->required(),TextInput::make('alt')->label('Description')->maxLength(250),
                ])->columns(2)->reorderable()->collapsible()->columnSpanFull(),
            ])->collapsed()->columnSpanFull(),
        ];
        return Workspace::tabs(['Gallery'=>[$sections[1]],'Cover'=>[$sections[0]],'Captions & links'=>[$sections[2]],'Review imagery'=>[$sections[3]]]);
    }
    public static function caseStudy(): array
    {
        $sections=[
            Section::make('The story behind the project')->description('Explain the challenge, design decisions and scope in simple language.')->schema([
                Select::make('case_study_type')->label('Case study type')->options([
                    'Residential design'=>'Residential design','Interior design / renovation'=>'Renovation / design','Luxury home staging'=>'Luxury home staging',
                    'Occupied staging'=>'Occupied seller refresh','Luxury property'=>'Luxury property','Property presentation'=>'Property presentation',
                    'Spec home'=>'New construction spec home','Model home'=>'Builder model / showcase','Turnkey second home'=>'Turnkey second home',
                    'Commercial staging'=>'Commercial staging','Vacation rental'=>'Vacation rental','Corporate branding'=>'Corporate branding',
                ])->searchable(),
                Textarea::make('project_brief')->label('Client brief / design challenge')->rows(4)->columnSpanFull(),
                ContentFields::editor('design_approach','projects/story')->label('Design approach'),
                Textarea::make('scope_of_work')->label('Rooms, services and scope of work')->rows(4)->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),
            Section::make('Before and after')->description('Add matching photographs of the same view. Drag pairs to reorder them.')->schema([
                Repeater::make('before_gallery')->label('Comparison pairs')->defaultItems(0)->schema([
                    ContentFields::photo('upload','projects/comparisons','Before photo')->requiredWithout('url'),
                    TextInput::make('url')->label('Or before photo URL')->url()->requiredWithout('upload'),
                    ContentFields::photo('after_upload','projects/comparisons','After photo'),
                    TextInput::make('after_url')->label('Or after photo URL')->url()->helperText('Choose a matching after photo. Older imported pairs can use the corresponding approved gallery photo.'),
                    TextInput::make('alt')->label('Describe the room or view')->maxLength(250),
                    TextInput::make('caption')->label('Optional comparison caption')->maxLength(250),
                ])->columns(2)->reorderable()->collapsible()->addActionLabel('Add before / after pair')->columnSpanFull()->collapsed(),
            ])->columnSpanFull(),
            Section::make('Results and client feedback')->description('Only verified outcomes and permissioned testimonials appear on the website.')->schema([
                Textarea::make('result_statement')->label('Outcome or transformation')->rows(4)->columnSpanFull(),
                Repeater::make('metrics')->label('Measured outcomes')->defaultItems(0)->schema([
                    TextInput::make('label')->label('What was measured')->required()->maxLength(100),
                    TextInput::make('value')->label('Verified value')->required()->maxLength(90),
                    TextInput::make('source')->label('Evidence / source')->maxLength(255),
                ])->columns(3)->reorderable()->collapsible()->addActionLabel('Add result')->columnSpanFull()->collapsed(),
                Textarea::make('client_quote')->label('Client feedback (with permission)')->rows(3)->columnSpanFull(),
                TextInput::make('quote_attribution')->label('Approved quote attribution')->maxLength(255),
                Toggle::make('results_verified')->label('Results and testimonial approved for display')->default(false),
            ])->columns(2)->columnSpanFull(),
        ];
        return Workspace::tabs(['Story'=>[$sections[0]],'Before & after'=>[$sections[1]],'Results'=>[$sections[2]]]);
    }
}
