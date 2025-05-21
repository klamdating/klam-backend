<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;

class Payments extends Model implements FromCollection, WithHeadings, ShouldAutoSize, WithEvents
{
    use Exportable;

    /**
     * The database table used by the model.
     *
     * @var string
     */
    protected $table = 'payments';

    /**
     * The request filter parameters.
     *
     * @var array
     */
    protected $request = [];

    /**
     * Payments constructor.
     *
     * @param array $request
     */
    public function __construct(array $request = [])
    {
        parent::__construct();
        $this->request = $request;
    }

    /**
     * Collection of data for export.
     *
     * @return \Illuminate\Support\Collection
     */
    public function collection()
    {
        $query = self::query();

        $sortBy = $this->request['sortBy'] ?? 'updated_at';
        $order = $this->request['order'] ?? 'DESC';

        if (!empty($this->request['transaction_id'])) {
            $query->where('transaction_id', 'like', '%' . $this->request['transaction_id'] . '%');
        }
        if (!empty($this->request['subscription_plan_id'])) {
            $query->where('subscription_plan_id', $this->request['subscription_plan_id']);
        }

        $payments = $query->orderBy($sortBy, $order)->get();

        $data = $payments->map(function ($payment) {
            return [
                'User Name'          => $payment->user->full_name ?? '',
                'Transaction Id'     => $payment->transaction_id,
                'Subscription Plans' => $payment->subscriptionPlan->plan_name ?? '',
                'Amount'             => '$' . $payment->amount,
                'Payment Date'       => $payment->created_at ? $payment->created_at->format('Y-m-d') : '',
            ];
        });

        return $data;
    }

    /**
     * Headings for the export.
     *
     * @return array
     */
    public function headings(): array
    {
        return [
            'User Name',
            'Transaction Id',
            'Subscription Plans',
            'Amount',
            'Payment Date',
        ];
    }

    /**
     * Register events for export.
     *
     * @return array
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $cellRange = 'A1:E1'; // All headers
                $event->sheet->getDelegate()->getStyle($cellRange)->getFont()->setSize(12);
            },
        ];
    }

    /**
     * Relationship to User model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id')->select('id', 'full_name');
    }

    /**
     * Relationship to SubscriptionPlan model.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function subscriptionPlan()
    {
        return $this->belongsTo(SubscriptionPlans::class, 'subscription_plan_id')->select('id', 'plan_name');
    }
}
