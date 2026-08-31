<?php

namespace App\Filament\Resources\Visits\Pages;

use App\Filament\Resources\Visits\VisitResource;
use App\Models\Visitor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateVisit extends CreateRecord
{
    protected static string $resource = VisitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // إنشاء الزائر أو تحديث بياناته بحسب الرقم الوطني
        $visitor = Visitor::updateOrCreate(
            ['national_id' => $data['national_id']],
            [
                'first_name'  => $data['first_name'],
                'last_name'   => $data['last_name'],
                'father_name' => $data['father_name'] ?? null,
                'mother_name' => $data['mother_name'] ?? null,
                'address'     => $data['address'] ?? null,
                'phone'       => $data['phone'],
            ]
        );

        // ربط معرف الزائر بالزيارة
        $data['visitor_id'] = $visitor->id;

        // إزالة الحقول المؤقتة غير الموجودة في جدول visits
        unset(
            $data['national_id'],
            $data['first_name'],
            $data['last_name'],
            $data['father_name'],
            $data['mother_name'],
            $data['address'],
            $data['phone']
        );

        return $data;
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title('تم تسجيل الزيارة بنجاح')
            ->body('تمت إضافة بيانات الزائر والزيارة بنجاح.');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}