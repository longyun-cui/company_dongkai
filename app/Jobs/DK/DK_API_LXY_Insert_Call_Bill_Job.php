<?php
namespace App\Jobs\DK;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;


use App\Models\DK_CC\DK_CC_API_Call_Bill;
use App\Models\DK_CC\DK_CC_API_Received_From_LXY;

use App\Repositories\DK\DK_Staff\DK_Staff__CommonRepository;

use Response, Auth, Validator, DB, Exception, Cache, Blade, Carbon, DateTime;
use QrCode, Excel;


class DK_API_LXY_Insert_Call_Bill_Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 600;

    protected $lxy_id;
    protected $commonRepository;

//    public $queue = 'queue_vip';

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($lxy_id)
    {
        //
        $this->lxy_id = $lxy_id;

        $this->onQueue('queue_lxy_insert_call_bill');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $lxy_id = $this->lxy_id;
        $lxy_record = DK_CC_API_Received_From_LXY::find($lxy_id);
        if(!$lxy_record) return;
        if(empty($lxy_record->content)) return;

        $content = json_decode($lxy_record->content, true);
        if(!$content) return;

        // 启动数据库事务
        DB::beginTransaction();
        try
        {

            $call_date = date('Ymd', strtotime($content['startedAt']));

            $call_bill_insert_data['sourceFrom'] = 'LXY';
//            $call_bill_insert_data['session'] = $content['recordUrl'];
            $call_bill_insert_data['callee'] = $content['customerPhone'];
            $call_bill_insert_data['callDate'] = $content['startedAt'];
            $call_bill_insert_data['startTime'] = $content['startedAt'];
            $call_bill_insert_data['timeLength'] = $content['duration'];
            $call_bill_insert_data['hangupCause'] = $content['hangupType'];

            $call_bill = (new DK_CC_API_Call_Bill)->setTable('dk_cc_api_call_bill_' . $call_date);
            $bool_cb = $call_bill->fill($call_bill_insert_data)->save();
            if(!$bool_cb) throw new Exception("DK_CC_API_Call_Bill--insert--fail");


            DB::commit();

            return;

        }
        catch (Exception $e)
        {
            DB::rollback();

            return;
        }

    }
}
