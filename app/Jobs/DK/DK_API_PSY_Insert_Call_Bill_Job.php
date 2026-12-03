<?php
namespace App\Jobs\DK;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;


use App\Models\DK_CC\DK_CC_API_Call_Bill;
use App\Models\DK_CC\DK_CC_API_Received_From_PSY;

use App\Repositories\DK\DK_Staff\DK_Staff__CommonRepository;

use Response, Auth, Validator, DB, Exception, Cache, Blade, Carbon, DateTime;
use QrCode, Excel;


class DK_API_PSY_Insert_Call_Bill_Job implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 600;

    protected $psy_id;
    protected $commonRepository;

//    public $queue = 'queue_vip';

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($psy_id)
    {
        //
        $this->psy_id = $psy_id;

        $this->onQueue('queue_psy_insert_call_bill');
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle_v1()
    {
        $psy_id = $this->psy_id;
        $psy_record = DK_CC_API_Received_From_PSY::find($psy_id);
        if(!$psy_record) return;
        if(empty($psy_record->content)) return;

        $content = json_decode($psy_record->content, true);
        if(!$content) return;

        // 启动数据库事务
        DB::beginTransaction();
        try
        {
            $data_list = $content['data'];
            foreach ($data_list as $data)
            {
                $call_date = date('Ymd', strtotime($data['start_stamp']));

                $call_bill_insert_data['sourceFrom'] = 'PSY';
                $call_bill_insert_data['session'] = $data['uuid'];
                $call_bill_insert_data['callee'] = $data['telephone'];
                $call_bill_insert_data['callDate'] = $data['start_stamp'];
                $call_bill_insert_data['startTime'] = $data['start_stamp'];
                $call_bill_insert_data['timeLength'] = $data['billsec'];
                $call_bill_insert_data['hangupCause'] = $data['hangup_cause'];

                $call_bill = (new DK_CC_API_Call_Bill)->setTable('dk_cc_api_call_bill_' . $call_date);
                $bool_cb = $call_bill->fill($call_bill_insert_data)->save();
                if(!$bool_cb) throw new Exception("DK_CC_API_Call_Bill--insert--fail");
            }

            DB::commit();

            return;

        }
        catch (Exception $e)
        {
            DB::rollback();

            return;
        }

    }
    public function handle()
    {
        $time = time();

        $psy_id = $this->psy_id;
        $psy_record = DK_CC_API_Received_From_PSY::find($psy_id);
        if (!$psy_record) return;
        if (empty($psy_record->content)) return;

        $content = json_decode($psy_record->content, true);
        if (!$data_list = $content['data'] ?? []) return;

        // 按日期分组
        $grouped = [];
        foreach ($data_list as $data) {
            $call_date = date('Ymd', strtotime($data['start_stamp']));
            $grouped[$call_date][] = [
                'sourceFrom'  => 'PSY',
                'session'     => $data['uuid'],
                'callee'      => $data['telephone'],
                'callDate'    => $data['start_stamp'],
                'startTime'   => $data['start_stamp'],
                'timeLength'  => $data['billsec'],
                'hangupCause' => $data['hangup_cause'],
                'created_at'  => $time,
                'updated_at'  => $time,
            ];
        }

        // 一个事务包所有分组的批量插入
        DB::beginTransaction();
        try {
            foreach ($grouped as $call_date => $records) {
                // 每 500 条一批，防止超 max_allowed_packet
                foreach (array_chunk($records, 500) as $chunk) {
                    $rows = DB::table('dk_cc_api_call_bill_' . $call_date)->insert($chunk);
                    if (!$rows) {
                        throw new Exception("DK_CC_API_Call_Bill_{$call_date}--insert--fail");
                    }
                }
            }
            DB::commit();
        } catch (Exception $e) {
            DB::rollback();
            // 可以加日志：Log::error($e->getMessage());
            return;
        }
    }
}
