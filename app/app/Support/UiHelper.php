<?php

namespace App\Support;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;

class UiHelper
{
    /**
     * Render a table column header label with an inline "?" helper icon tooltip.
     *
     * Uses htmlspecialchars-escaped Alpine expression inside x-tooltip so double
     * quotes never truncate the HTML attribute, and x-on:click.stop.prevent so
     * hovering/clicking the icon on sortable columns never triggers sorting.
     */
    public static function header(string $label, string $tooltip): HtmlString
    {
        $escapedLabel = e($label);
        $alpineExpr = e('{ content: '.Js::from($tooltip)->toHtml().', theme: $store.theme }');

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" width="14" height="14" aria-hidden="true">'
            .'<path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0ZM8.94 6.94a.75.75 0 1 1-1.061-1.061 3 3 0 1 1 2.871 5.026v.345a.75.75 0 0 1-1.5 0v-.5c0-.72.57-1.172 1.081-1.287A1.5 1.5 0 1 0 8.94 6.94ZM10 15a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />'
            .'</svg>';

        return new HtmlString(
            '<span class="sis-col-header">'
            ."<span>{$escapedLabel}</span>"
            ."<span class=\"sis-help-icon\" tabindex=\"0\" role=\"button\" aria-label=\"Bantuan: {$escapedLabel}\" "
            .'x-on:click.stop.prevent x-on:keydown.enter.stop.prevent x-on:keydown.space.stop.prevent '
            ."x-tooltip=\"{$alpineExpr}\">"
            .$svg
            .'</span>'
            .'</span>'
        );
    }

    /**
     * Reusable "Panduan" header button that opens a concise help modal.
     *
     * @param  array<string, string>  $items  Map of [topic => concise description]
     */
    public static function pageHelpAction(string $heading, string $intro, array $items): Action
    {
        return Action::make('page_help')
            ->label('Panduan')
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('gray')
            ->outlined()
            ->tooltip('Penjelasan singkat & tips halaman ini')
            ->modalHeading($heading)
            ->modalWidth('lg')
            ->modalContent(view('filament.components.page-help', [
                'intro' => $intro,
                'items' => $items,
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /**
     * Standardized compact outlined "Ubah" button for table rows.
     */
    public static function editAction(?string $tooltip = 'Edit data ini'): EditAction
    {
        return EditAction::make()
            ->label('Ubah')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->button()
            ->size(Size::ExtraSmall)
            ->color('gray')
            ->outlined()
            ->tooltip($tooltip);
    }

    /**
     * Standardized "Hapus" item (intended inside an ActionGroup dropdown to avoid accidental clicks).
     */
    public static function deleteAction(?string $tooltip = 'Hapus data ini'): DeleteAction
    {
        return DeleteAction::make()
            ->label('Hapus')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->tooltip($tooltip);
    }

    /**
     * Standardized compact outlined dropdown ActionGroup for secondary table row actions.
     *
     * @param  array<int, Action|ActionGroup>  $actions
     */
    public static function actionGroup(
        array $actions,
        string $label = 'Aksi',
        ?string $tooltip = 'Pilih aksi lainnya',
        string $color = 'gray',
        BackedEnum|string|null $icon = null,
    ): ActionGroup {
        return ActionGroup::make($actions)
            ->label($label)
            ->icon($icon ?? Heroicon::OutlinedEllipsisHorizontal)
            ->button()
            ->size(Size::ExtraSmall)
            ->color($color)
            ->outlined()
            ->dropdownPlacement('bottom-end')
            ->tooltip($tooltip);
    }

    /**
     * Standardized compact outlined button for a standalone table row action.
     */
    public static function tableAction(
        string $name,
        string $label,
        BackedEnum|string $icon,
        string $color = 'gray',
        ?string $tooltip = null,
    ): Action {
        $action = Action::make($name)
            ->label($label)
            ->icon($icon)
            ->button()
            ->size(Size::ExtraSmall)
            ->color($color)
            ->outlined();

        if ($tooltip !== null) {
            $action->tooltip($tooltip);
        }

        return $action;
    }
}
