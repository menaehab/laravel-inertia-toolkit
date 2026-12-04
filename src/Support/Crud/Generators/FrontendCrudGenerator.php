<?php

namespace MenaEhab\InertiaToolkit\Support\Crud\Generators;

use MenaEhab\InertiaToolkit\Support\Crud\CrudColumn;
use MenaEhab\InertiaToolkit\Support\Crud\CrudContext;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class FrontendCrudGenerator
{
    public function __construct(
        protected Filesystem $files
    ) {}

    public function generateTypeScriptType(CrudContext $ctx, bool $force = false): string
    {
        $path = resource_path("js/types/{$ctx->kebabSingular}.ts");

        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): resources/js/types/{$ctx->kebabSingular}.ts";
        }

        $propLines = array_map(
            fn (CrudColumn $col) => '    '.$col->toTypeScriptProperty(),
            $ctx->columns
        );
        $propsBlock = implode("\n", $propLines);

        $content = <<<TS
export interface {$ctx->modelName} {
    id: number;
{$propsBlock}
    created_at?: string;
    updated_at?: string;
}

export interface {$ctx->modelName}Filters {
    search?: string | null;
    per_page?: number | string | null;
    [key: string]: unknown;
}

TS;

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);
        $this->exportTypeInIndex($ctx->kebabSingular);

        return "Created: resources/js/types/{$ctx->kebabSingular}.ts";
    }

    /**
     * @param  array<int, string>|null  $methods
     * @return array<int, string>
     */
    public function generatePagesAndForm(CrudContext $ctx, bool $force = false, ?array $methods = null): array
    {
        $results = [];
        $allowed = $methods ?? ['index', 'create', 'edit', 'show'];

        if (in_array('create', $allowed, true) || in_array('edit', $allowed, true)) {
            $formPath = resource_path("js/components/forms/{$ctx->kebabSingular}-form.tsx");
            $results[] = $this->writeIfNeeded($formPath, $this->buildFormComponent($ctx), $force, "resources/js/components/forms/{$ctx->kebabSingular}-form.tsx");
        }

        $pages = [
            'index' => $this->buildIndexPage($ctx),
            'create' => $this->buildCreatePage($ctx),
            'edit' => $this->buildEditPage($ctx),
            'show' => $this->buildShowPage($ctx),
        ];

        foreach ($pages as $page => $content) {
            if (! in_array($page, $allowed, true)) {
                continue;
            }

            $path = resource_path("js/pages/{$ctx->kebabPlural}/{$page}.tsx");
            $results[] = $this->writeIfNeeded($path, $content, $force, "resources/js/pages/{$ctx->kebabPlural}/{$page}.tsx");
        }

        return $results;
    }

    public function registerKeywords(CrudContext $ctx, ?string $arabicSingular = null, ?string $arabicPlural = null): string
    {
        $path = lang_path('ar/keywords.php');

        if (! $this->files->exists($path)) {
            return 'Skipped: lang/ar/keywords.php not found.';
        }

        $content = $this->files->get($path);
        $singular = filled($arabicSingular) ? trim($arabicSingular) : Str::headline($ctx->modelName);
        $plural = filled($arabicPlural) ? trim($arabicPlural) : Str::headline($ctx->pluralModel);

        $candidates = [
            $ctx->snakePlural => $plural,
            $ctx->snakeSingular => $singular,
            "view_{$ctx->snakePlural}" => "عرض {$plural}",
            "add_{$ctx->snakePlural}" => "إضافة {$singular}",
            "update_{$ctx->snakePlural}" => "تعديل {$singular}",
            "delete_{$ctx->snakePlural}" => "حذف {$singular}",
            "add_{$ctx->snakeSingular}" => "إضافة {$singular}",
            "edit_{$ctx->snakeSingular}" => "تعديل {$singular}",
            "delete_{$ctx->snakeSingular}" => "حذف {$singular}",
            "view_{$ctx->snakeSingular}" => "عرض {$singular}",
            "{$ctx->snakePlural}_management" => "إدارة {$plural}",
            "{$ctx->snakePlural}_list" => "قائمة {$plural}",
            "showing_{$ctx->snakePlural}_results" => "عرض :from إلى :to من أصل :total {$singular}",
            "search_{$ctx->snakePlural}" => "البحث في {$plural}...",
            "no_{$ctx->snakePlural}_found" => "لم يتم العثور على {$plural}",
            "no_{$ctx->snakePlural}_description" => 'لم يتم العثور على أي نتائج مطابقة لبحثك أو لا توجد بيانات مسجلة حالياً.',
            "delete_{$ctx->snakeSingular}_confirm_title" => "تأكيد حذف {$singular}",
            "delete_{$ctx->snakeSingular}_confirm_message" => "هل أنت متأكد من رغبتك في حذف {$singular} \":name\"؟ هذا الإجراء لا يمكن التراجع عنه.",
            "back_to_{$ctx->snakePlural}" => "العودة لقائمة {$plural}",
            "create_{$ctx->snakeSingular}_desc" => "أدخل بيانات {$singular} الجديد لحفظه في النظام",
            "edit_{$ctx->snakeSingular}_desc" => "تعديل بيانات {$singular} :name",
            "{$ctx->snakeSingular}_info" => "بيانات {$singular}",
            "{$ctx->snakeSingular}_info_desc" => "المعلومات الأساسية لـ {$singular}",
            "{$ctx->snakeSingular}_profile_desc" => "عرض تفاصيل وبيانات {$singular}",
        ];

        foreach ($ctx->columns as $column) {
            $candidates[$column->name] ??= Str::headline($column->name);
        }

        $missingLines = [];
        foreach ($candidates as $key => $value) {
            if (! str_contains($content, "'{$key}' =>")) {
                $escaped = str_replace("'", "\\'", $value);
                $missingLines[] = "    '{$key}' => '{$escaped}',";
            }
        }

        if ($missingLines === []) {
            return "Skipped (exists): Keywords for [{$ctx->snakePlural}] already in lang/ar/keywords.php";
        }

        $block = "\n    // {$ctx->modelName} Management\n".implode("\n", $missingLines)."\n";
        $updated = preg_replace('/\n\];\s*$/', "{$block}];\n", $content);

        if ($updated === null) {
            return 'Warning: Could not append keywords to lang/ar/keywords.php.';
        }

        $this->files->put($path, $updated);

        return 'Updated: Added '.count($missingLines).' translation keys to lang/ar/keywords.php';
    }

    protected function exportTypeInIndex(string $kebabSingular): void
    {
        $indexPath = resource_path('js/types/index.ts');

        if (! $this->files->exists($indexPath)) {
            return;
        }

        $exportLine = "export type * from \"./{$kebabSingular}\";";
        $content = $this->files->get($indexPath);

        if (str_contains($content, $exportLine) || str_contains($content, "'./{$kebabSingular}'")) {
            return;
        }

        $updated = rtrim($content)."\n{$exportLine}\n";
        $this->files->put($indexPath, $updated);
    }

    protected function buildFormComponent(CrudContext $ctx): string
    {
        $propVar = $ctx->camelSingular;
        $formTsTypes = implode("\n", array_map(fn (CrudColumn $col) => '        '.$col->toReactFormTsType(), $ctx->columns));
        $formDefaults = implode("\n", array_map(fn (CrudColumn $col) => '        '.$col->toReactFormDefault($propVar), $ctx->columns));
        $fieldsJsx = implode("\n\n", array_map(fn (CrudColumn $col) => $this->buildFormFieldJsx($col), $ctx->columns));

        return <<<TSX
import { Link, useForm } from '@inertiajs/react';
import { Save } from 'lucide-react';
import React from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import useTranslation from '@/hooks/use-translation';
import { index as indexRoute } from '@/routes/{$ctx->kebabPlural}';
import type { {$ctx->modelName} } from '@/types';

export interface {$ctx->modelName}FormProps {
    {$propVar}?: {$ctx->modelName};
    submitUrl: string;
    method?: 'post' | 'put';
    cancelHref?: string;
    submitLabel?: string;
}

export function {$ctx->modelName}Form({
    {$propVar},
    submitUrl,
    method = 'post',
    cancelHref,
    submitLabel,
}: {$ctx->modelName}FormProps) {
    const { t } = useTranslation();
    const isEdit = Boolean({$propVar});

    const { data, setData, post, put, processing, errors } = useForm<{
{$formTsTypes}
    }>({
{$formDefaults}
    });

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (method === 'put') {
            put(submitUrl, { preserveScroll: true });
        } else {
            post(submitUrl, { preserveScroll: true });
        }
    };

    return (
        <form onSubmit={handleSubmit} className="space-y-6">
            <Card>
                <CardHeader>
                    <CardTitle className="text-base">
                        {t('keywords.{$ctx->snakeSingular}_info')}
                    </CardTitle>
                    <CardDescription>
                        {t('keywords.{$ctx->snakeSingular}_info_desc')}
                    </CardDescription>
                </CardHeader>

                <CardContent className="space-y-4">
                    <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
{$fieldsJsx}
                    </div>
                </CardContent>
            </Card>

            <div className="flex items-center justify-end gap-3 pt-2">
                <Button variant="outline" asChild disabled={processing}>
                    <Link href={cancelHref || indexRoute().url}>
                        {t('keywords.cancel')}
                    </Link>
                </Button>

                <Button
                    type="submit"
                    disabled={processing}
                    className="min-w-28 cursor-pointer gap-2"
                >
                    <Save className="size-4" />
                    <span>
                        {submitLabel ||
                            (isEdit
                                ? t('keywords.save_changes')
                                : t('keywords.save'))}
                    </span>
                </Button>
            </div>
        </form>
    );
}

export default {$ctx->modelName}Form;

TSX;
    }

    protected function buildFormFieldJsx(CrudColumn $col): string
    {
        $requiredAttr = $col->nullable ? '' : ' required';

        if ($col->type === 'boolean') {
            return <<<TSX
                        <div className="flex items-center gap-2 pt-6">
                            <input
                                id="{$col->name}"
                                type="checkbox"
                                checked={Boolean(data.{$col->name})}
                                onChange={(e) => setData('{$col->name}', e.target.checked)}
                                disabled={processing}
                                className="size-4 rounded border-input text-primary focus:ring-ring"
                            />
                            <Label htmlFor="{$col->name}">
                                {t('keywords.{$col->name}')}
                            </Label>
                            <InputError message={errors.{$col->name}} />
                        </div>
TSX;
        }

        if ($col->type === 'text') {
            return <<<TSX
                        <div className="space-y-2 md:col-span-2">
                            <Label htmlFor="{$col->name}"{$requiredAttr}>
                                {t('keywords.{$col->name}')}
                            </Label>
                            <textarea
                                id="{$col->name}"
                                rows={3}
                                value={data.{$col->name}}
                                onChange={(e) => setData('{$col->name}', e.target.value)}
                                placeholder={t('keywords.{$col->name}')}
                                disabled={processing}
                                className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"{$requiredAttr}
                            />
                            <InputError message={errors.{$col->name}} />
                        </div>
TSX;
        }

        $inputType = match ($col->type) {
            'integer', 'bigint', 'decimal', 'float', 'foreignId' => 'number',
            'date' => 'date',
            'datetime', 'timestamp' => 'datetime-local',
            default => 'text',
        };

        $stepAttr = in_array($col->type, ['decimal', 'float'], true) ? "\n                                step=\"0.01\"" : '';

        return <<<TSX
                        <div className="space-y-2">
                            <Label htmlFor="{$col->name}"{$requiredAttr}>
                                {t('keywords.{$col->name}')}
                            </Label>
                            <Input
                                id="{$col->name}"
                                type="{$inputType}"{$stepAttr}
                                value={data.{$col->name}}
                                onChange={(e) => setData('{$col->name}', e.target.value)}
                                placeholder={t('keywords.{$col->name}')}
                                disabled={processing}{$requiredAttr}
                            />
                            <InputError message={errors.{$col->name}} />
                        </div>
TSX;
    }

    protected function buildIndexPage(CrudContext $ctx): string
    {
        $displayCol = $ctx->displayColumn();
        $listVar = $ctx->camelPlural;
        $itemVar = $ctx->camelSingular;
        $columnDefs = implode("\n", array_map(
            fn (CrudColumn $col) => $this->buildTableColumnJsx($ctx, $col, $col->name === $displayCol),
            $ctx->columns
        ));

        return <<<TSX
import { Head, Link, router } from '@inertiajs/react';
import { Eye, Layers, Pencil, Trash2 } from 'lucide-react';
import React, { useMemo, useState } from 'react';
import { DataTable, type Column } from '@/components/data-table';
import { DeleteConfirmDialog } from '@/components/delete-confirm-dialog';
import { PageHeader } from '@/components/page-header';
import { TableFilters } from '@/components/table-filters';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { useFlashToast } from '@/hooks/use-flash-toast';
import usePermission from '@/hooks/use-permission';
import useTranslation from '@/hooks/use-translation';
import {
    create as createRoute,
    destroy as destroyRoute,
    edit as editRoute,
    index as indexRoute,
    show as showRoute,
} from '@/routes/{$ctx->kebabPlural}';
import type { {$ctx->modelName} } from '@/types';
import type { PaginatedData } from '@/types/pagination';

interface Props {
    {$listVar}: PaginatedData<{$ctx->modelName}>;
    filters: {
        search?: string | null;
    };
}

export default function Index({ {$listVar}, filters }: Props) {
    const { t } = useTranslation();
    const { can } = usePermission();
    useFlashToast();

    const [itemToDelete, setItemToDelete] = useState<{$ctx->modelName} | null>(null);
    const [isDeleting, setIsDeleting] = useState(false);

    const confirmDelete = () => {
        if (!itemToDelete) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyRoute(itemToDelete.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setItemToDelete(null);
            },
        });
    };

    const columns: Column<{$ctx->modelName}>[] = useMemo(
        () => [
            {
                id: 'index',
                header: '#',
                width: '60px',
                className: 'font-mono text-xs text-muted-foreground',
                cell: (_row, index) => ({$listVar}.from ?? 1) + index,
            },
{$columnDefs}
            {
                header: t('keywords.actions'),
                align: 'center',
                width: '140px',
                cell: ({$itemVar}) => (
                    <div className="flex items-center justify-center gap-1">
                        {can('view_{$ctx->snakePlural}') && (
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-blue-600 transition-colors hover:bg-blue-500/10 hover:text-blue-700 dark:text-blue-400 dark:hover:bg-blue-500/20 dark:hover:text-blue-300"
                                asChild
                                title={t('keywords.view_{$ctx->snakeSingular}')}
                            >
                                <Link href={showRoute({$itemVar}.id).url}>
                                    <Eye className="size-4" />
                                </Link>
                            </Button>
                        )}

                        {can('update_{$ctx->snakePlural}') && (
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-amber-600 transition-colors hover:bg-amber-500/10 hover:text-amber-700 dark:text-amber-400 dark:hover:bg-amber-500/20 dark:hover:text-amber-300"
                                asChild
                                title={t('keywords.edit_{$ctx->snakeSingular}')}
                            >
                                <Link href={editRoute({$itemVar}.id).url}>
                                    <Pencil className="size-4" />
                                </Link>
                            </Button>
                        )}

                        {can('delete_{$ctx->snakePlural}') && (
                            <Button
                                variant="ghost"
                                size="icon"
                                className="size-8 text-destructive transition-colors hover:bg-destructive/10 hover:text-destructive dark:hover:bg-destructive/20"
                                onClick={() => setItemToDelete({$itemVar})}
                                title={t('keywords.delete_{$ctx->snakeSingular}')}
                            >
                                <Trash2 className="size-4" />
                            </Button>
                        )}
                    </div>
                ),
            },
        ],
        [t, {$listVar}.from, can],
    );

    return (
        <>
            <Head title={t('keywords.{$ctx->snakePlural}')} />

            <div className="space-y-6">
                <PageHeader
                    title={t('keywords.{$ctx->snakePlural}')}
                    description={t('keywords.{$ctx->snakePlural}_management')}
                    icon={Layers}
                    addHref={can('add_{$ctx->snakePlural}') ? createRoute().url : undefined}
                    addLabel={t('keywords.add_{$ctx->snakeSingular}')}
                />

                <Card>
                    <TableFilters
                        title={t('keywords.{$ctx->snakePlural}_list')}
                        description={t('keywords.showing_{$ctx->snakePlural}_results', {
                            from: {$listVar}.from ?? 0,
                            to: {$listVar}.to ?? 0,
                            total: {$listVar}.total,
                        })}
                        searchRoute={indexRoute().url}
                        searchPlaceholder={t('keywords.search_{$ctx->snakePlural}')}
                        initialSearch={filters.search}
                    />

                    <CardContent className="p-0">
                        <DataTable
                            columns={columns}
                            data={{$listVar}.data}
                            pagination={{$listVar}}
                            emptyTitle={t('keywords.no_{$ctx->snakePlural}_found')}
                            emptyDescription={t('keywords.no_{$ctx->snakePlural}_description')}
                        />
                    </CardContent>
                </Card>
            </div>

            <DeleteConfirmDialog
                open={!!itemToDelete}
                onOpenChange={(open) => {
                    if (!open) {
                        setItemToDelete(null);
                    }
                }}
                title={t('keywords.delete_{$ctx->snakeSingular}_confirm_title')}
                description={
                    itemToDelete
                        ? t('keywords.delete_{$ctx->snakeSingular}_confirm_message', {
                              name: String(itemToDelete.{$displayCol} ?? itemToDelete.id),
                          })
                        : undefined
                }
                onConfirm={confirmDelete}
                isDeleting={isDeleting}
            />
        </>
    );
}

TSX;
    }

    protected function buildTableColumnJsx(CrudContext $ctx, CrudColumn $col, bool $isLinkColumn): string
    {
        $itemVar = $ctx->camelSingular;

        if ($isLinkColumn) {
            return <<<TSX
            {
                header: t('keywords.{$col->name}'),
                accessorKey: '{$col->name}',
                cell: ({$itemVar}) =>
                    can('view_{$ctx->snakePlural}') ? (
                        <Link
                            href={showRoute({$itemVar}.id).url}
                            className="font-medium text-foreground transition-colors hover:text-primary hover:underline"
                        >
                            {{$itemVar}.{$col->name}}
                        </Link>
                    ) : (
                        <span className="font-medium text-foreground">
                            {{$itemVar}.{$col->name}}
                        </span>
                    ),
            },
TSX;
        }

        if ($col->type === 'boolean') {
            return <<<TSX
            {
                header: t('keywords.{$col->name}'),
                accessorKey: '{$col->name}',
                cell: ({$itemVar}) => (
                    <span>
                        {{$itemVar}.{$col->name} ? t('keywords.yes') : t('keywords.no')}
                    </span>
                ),
            },
TSX;
        }

        return <<<TSX
            {
                header: t('keywords.{$col->name}'),
                accessorKey: '{$col->name}',
                cell: ({$itemVar}) => <span>{{$itemVar}.{$col->name} ?? '-'}</span>,
            },
TSX;
    }

    protected function buildCreatePage(CrudContext $ctx): string
    {
        return <<<TSX
import { Head } from '@inertiajs/react';
import { ArrowLeft, Layers } from 'lucide-react';
import React from 'react';
import { {$ctx->modelName}Form } from '@/components/forms/{$ctx->kebabSingular}-form';
import { PageHeader } from '@/components/page-header';
import useTranslation from '@/hooks/use-translation';
import {
    index as indexRoute,
    store as storeRoute,
} from '@/routes/{$ctx->kebabPlural}';

export default function Create() {
    const { t } = useTranslation();

    return (
        <>
            <Head title={t('keywords.add_{$ctx->snakeSingular}')} />

            <div className="space-y-6">
                <PageHeader
                    title={t('keywords.add_{$ctx->snakeSingular}')}
                    description={t('keywords.create_{$ctx->snakeSingular}_desc')}
                    icon={Layers}
                    backHref={indexRoute().url}
                    backLabel={t('keywords.back_to_{$ctx->snakePlural}')}
                    backIcon={ArrowLeft}
                />

                <{$ctx->modelName}Form
                    submitUrl={storeRoute().url}
                    method="post"
                    cancelHref={indexRoute().url}
                    submitLabel={t('keywords.add_{$ctx->snakeSingular}')}
                />
            </div>
        </>
    );
}

TSX;
    }

    protected function buildEditPage(CrudContext $ctx): string
    {
        $itemVar = $ctx->camelSingular;
        $displayCol = $ctx->displayColumn();

        return <<<TSX
import { Head } from '@inertiajs/react';
import { ArrowLeft, Layers } from 'lucide-react';
import React from 'react';
import { {$ctx->modelName}Form } from '@/components/forms/{$ctx->kebabSingular}-form';
import { PageHeader } from '@/components/page-header';
import useTranslation from '@/hooks/use-translation';
import {
    index as indexRoute,
    show as showRoute,
    update as updateRoute,
} from '@/routes/{$ctx->kebabPlural}';
import type { {$ctx->modelName} } from '@/types';

interface Props {
    {$itemVar}: {$ctx->modelName};
}

export default function Edit({ {$itemVar} }: Props) {
    const { t } = useTranslation();

    return (
        <>
            <Head
                title={`\${t('keywords.edit_{$ctx->snakeSingular}')} - \${{$itemVar}.{$displayCol} ?? {$itemVar}.id}`}
            />

            <div className="space-y-6">
                <PageHeader
                    title={t('keywords.edit_{$ctx->snakeSingular}')}
                    description={t('keywords.edit_{$ctx->snakeSingular}_desc', {
                        name: String({$itemVar}.{$displayCol} ?? {$itemVar}.id),
                    })}
                    icon={Layers}
                    backHref={
                        {$itemVar}?.id
                            ? showRoute({$itemVar}.id).url
                            : indexRoute().url
                    }
                    backLabel={t('keywords.view_{$ctx->snakeSingular}')}
                    backIcon={ArrowLeft}
                />

                <{$ctx->modelName}Form
                    {$itemVar}={$itemVar}
                    submitUrl={
                        {$itemVar}?.id
                            ? updateRoute({$itemVar}.id).url
                            : ''
                    }
                    method="put"
                    cancelHref={indexRoute().url}
                    submitLabel={t('keywords.save_changes')}
                />
            </div>
        </>
    );
}

TSX;
    }

    protected function buildShowPage(CrudContext $ctx): string
    {
        $itemVar = $ctx->camelSingular;
        $displayCol = $ctx->displayColumn();

        $fieldCards = implode("\n\n", array_map(function (CrudColumn $col) use ($itemVar) {
            $valueExpr = $col->type === 'boolean'
                ? "{{$itemVar}.{$col->name} ? t('keywords.yes') : t('keywords.no')}"
                : "{{$itemVar}.{$col->name} ?? '-'}";

            return <<<TSX
                            <div className="rounded-md border border-border bg-muted/20 p-3.5">
                                <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                    <Layers className="size-3.5 text-foreground" />
                                    <span>{t('keywords.{$col->name}')}</span>
                                </div>
                                <p className="mt-1.5 text-sm font-semibold text-foreground">
                                    {$valueExpr}
                                </p>
                            </div>
TSX;
        }, $ctx->columns));

        return <<<TSX
import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Calendar, Clock, Layers, Pencil, Trash2 } from 'lucide-react';
import React, { useState } from 'react';
import { DeleteConfirmDialog } from '@/components/delete-confirm-dialog';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { useDateFormatter } from '@/hooks/use-date-formatter';
import { useFlashToast } from '@/hooks/use-flash-toast';
import usePermission from '@/hooks/use-permission';
import useTranslation from '@/hooks/use-translation';
import {
    destroy as destroyRoute,
    edit as editRoute,
    index as indexRoute,
} from '@/routes/{$ctx->kebabPlural}';
import type { {$ctx->modelName} } from '@/types';

interface Props {
    {$itemVar}: {$ctx->modelName};
}

export default function Show({ {$itemVar} }: Props) {
    const { t } = useTranslation();
    const { formatDateTime } = useDateFormatter();
    const { can } = usePermission();
    useFlashToast();

    const [isDeleteDialogOpen, setIsDeleteDialogOpen] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const handleDelete = () => {
        if (!{$itemVar}?.id) {
            return;
        }

        setIsDeleting(true);
        router.delete(destroyRoute({$itemVar}.id).url, {
            preserveScroll: true,
            onFinish: () => {
                setIsDeleting(false);
                setIsDeleteDialogOpen(false);
            },
        });
    };

    return (
        <>
            <Head
                title={`\${t('keywords.view_{$ctx->snakeSingular}')} - \${{$itemVar}.{$displayCol} ?? {$itemVar}.id}`}
            />

            <div className="space-y-6">
                <PageHeader
                    title={String({$itemVar}.{$displayCol} ?? {$itemVar}.id)}
                    description={t('keywords.{$ctx->snakeSingular}_profile_desc')}
                    icon={Layers}
                    backHref={indexRoute().url}
                    backLabel={t('keywords.back_to_{$ctx->snakePlural}')}
                    backIcon={ArrowLeft}
                    actions={
                        can('update_{$ctx->snakePlural}') || can('delete_{$ctx->snakePlural}') ? (
                            <div className="flex items-center gap-2">
                                {can('update_{$ctx->snakePlural}') && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="gap-2"
                                    >
                                        <Link href={editRoute({$itemVar}.id).url}>
                                            <Pencil className="size-4" />
                                            <span>{t('keywords.edit_{$ctx->snakeSingular}')}</span>
                                        </Link>
                                    </Button>
                                )}
                                {can('delete_{$ctx->snakePlural}') && (
                                    <Button
                                        variant="destructive"
                                        size="sm"
                                        className="gap-2"
                                        onClick={() => setIsDeleteDialogOpen(true)}
                                    >
                                        <Trash2 className="size-4" />
                                        <span>{t('keywords.delete_{$ctx->snakeSingular}')}</span>
                                    </Button>
                                )}
                            </div>
                        ) : undefined
                    }
                />

                <Card>
                    <CardHeader className="pb-4">
                        <CardTitle className="text-base font-semibold">
                            {t('keywords.{$ctx->snakeSingular}_info')}
                        </CardTitle>
                        <CardDescription className="text-xs">
                            {t('keywords.{$ctx->snakeSingular}_info_desc')}
                        </CardDescription>
                    </CardHeader>

                    <CardContent>
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
{$fieldCards}

                            <div className="rounded-md border border-border bg-muted/20 p-3.5">
                                <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                    <Calendar className="size-3.5 text-foreground" />
                                    <span>{t('keywords.created_at')}</span>
                                </div>
                                <p className="mt-1.5 text-sm font-medium text-foreground">
                                    {formatDateTime({$itemVar}.created_at)}
                                </p>
                            </div>

                            <div className="rounded-md border border-border bg-muted/20 p-3.5">
                                <div className="flex items-center gap-2 text-xs font-medium uppercase tracking-wider text-muted-foreground">
                                    <Clock className="size-3.5 text-foreground" />
                                    <span>{t('keywords.updated_at')}</span>
                                </div>
                                <p className="mt-1.5 text-sm font-medium text-foreground">
                                    {formatDateTime({$itemVar}.updated_at)}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <DeleteConfirmDialog
                open={isDeleteDialogOpen}
                onOpenChange={setIsDeleteDialogOpen}
                onConfirm={handleDelete}
                title={t('keywords.delete_{$ctx->snakeSingular}_confirm_title')}
                description={t('keywords.delete_{$ctx->snakeSingular}_confirm_message', {
                    name: String({$itemVar}.{$displayCol} ?? {$itemVar}.id),
                })}
                confirmLabel={t('keywords.confirm_delete')}
                cancelLabel={t('keywords.cancel')}
                isDeleting={isDeleting}
            />
        </>
    );
}

TSX;
    }

    protected function writeIfNeeded(string $path, string $content, bool $force, string $label): string
    {
        if ($this->files->exists($path) && ! $force) {
            return "Skipped (exists): {$label}";
        }

        $this->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);

        return "Created: {$label}";
    }

    protected function ensureDirectoryExists(string $dir): void
    {
        if (! $this->files->isDirectory($dir)) {
            $this->files->makeDirectory($dir, 0755, true);
        }
    }
}
