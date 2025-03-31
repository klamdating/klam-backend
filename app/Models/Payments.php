<?php 
namespace App\Models; 
use Eloquent;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
/**
 * Cms Model
 */
class Payments extends Eloquent implements FromCollection,WithHeadings,ShouldAutoSize,WithEvents  {
	
	/**
	 * The database table used by the model.
	 *
	 * @var string
	 */
	 
	protected $table = 'payments';

	public function __construct ($request=array())
    {
        return $this->request = $request;
    }

	public function collection(){
		$data   = [];
		

		$DB     = Payments::query();
		$sortBy = isset($this->request['sortBy']) ? $this->request['sortBy'] : 'updated_at';
	    $order  = isset($this->request['order']) ? $this->request['order']   : 'DESC';
	    if(isset($this->request['transaction_id'])){  
	    	$DB->where("transaction_id",'like','%'.$this->request['transaction_id'].'%');
	    }
	    if(isset($this->request['subscription_plan_id'])){
	    	$DB->where("subscription_plan_id",$this->request['subscription_plan_id']);
	    }
		$arr    = $DB->orderBy($sortBy, $order)->get();
        if(!$arr->isEmpty()){
        	foreach ($arr as $key => $value) {
        		$temp['User Name']          = isset($value->User->full_name) ? $value->User->full_name : '';
        		$temp['Transaction Id']     = $value->transaction_id;
        		$temp['Subscription Plans'] = $value->subscriptionPlans->plan_name;
        		$temp['Amount']             = '$'.$value->amount;
        		$temp['Payment Date']       = isset($value->created_at) ?  date('Y-m-d',strtotime($value->created_at)) : '';
        		$data[] = $temp;
        	}
        } 

        return collect($data);
    }

    public function headings(): array
    {
        return [
            'User Name',
            'Transaction Id',
            'Subscription Plans',
            'Amount',
            'Payment Date'
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class    => function(AfterSheet $event) {
                $cellRange = 'A1:E1'; // All headers
                $event->sheet->getDelegate()->getStyle($cellRange)->getFont()->setSize(12);
            },
        ];
    }


    public function user() {
    	return  $this->belongsTo('App\Models\User','user_id')->select('id','full_name');
    	
    }

    public function subscriptionPlans() {
    	return $this->belongsTo('App\Models\SubscriptionPlans','subscription_plan_id')->select('id','plan_name');
    }


	
}
