<?php

namespace App\Http\Controllers\Par;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests;
use Carbon\Carbon;
use Auth;
use DB;
use File;


use App\accountabilityHeaders;
use App\accountabilityDetails;
use App\SelectMaster;
use App\UserDetails;
use App\parDetails;
use App\Remarks;
use App\Items;
use App\Logs;
use App\Contractor;

class ParController extends Controller {

    public function landing(){  
        return view('landing');
    }

    public function dashboard(){
          
        $transactions = Logs::where('affected_field','doc_status')->orderBy('id','desc')->get();
        $items        = Logs::where('affected_field','qty')->orderBy('id','desc')->get();
        $activities   = Logs::orderBy('id','desc')->paginate(10);

        return view('par.home',compact('transactions','items','activities'));
    }

    public function index(Request $request)
    {

        $close_data = SelectMaster::where('select_option','close_par')->orderBy('id','asc')->get();
        $datas = parDetails::orderBy('header_id', 'desc');
        //logger($request);
        
        // if (request()->has('header_id') && $request->header_id != NULL) {
        //     // $header_id = (int)request('header_id');

        //     $header_id = accountabilityHeaders::where('new_ref_code', $request->header_id)->first()->id;

        //     // $header_id = accountabilityHeaders::where('new_ref_code', $request->header_id)->first()?->id ?? (int)$request->header_id;

        //     $datas->where(function ($query) use ($header_id) {
        //         $query->where('header_id', $header_id);
                
        //     });
        // }

        if (request()->has('header_id') && $request->header_id != NULL) {
            // $header_id = (int)request('header_id');
 
            $header_id = accountabilityHeaders::where('new_ref_code', $request->header_id)->first();
 
            if($header_id){
                $header_id = $header_id->id;
            }
            else{
                $header_id = (int)request('header_id');
            }
 
            $datas->where(function ($query) use ($header_id) {
                $query->where('header_id', $header_id);
               
            });
        }
        if (request()->has('accountable')&& $request->accountable !=NULL) {
            $accountable = request('accountable');
            $datas->where('accountable', 'like', "%$accountable%");
            
        }
      
        if (request()->has('serial_or_po_no')&& $request->serial_or_po_no !=NULL) {
            $filter_no = request('serial_or_po_no');
            $datas->where(function ($query) use ($filter_no) {
                $query->where('po_no', 'like', "%$filter_no%") //where('serial_no2', 'like', "%$filter_no%")
                      ->orWhere('serial_no', 'like', "%$filter_no%")
                      ->orWhere('detail_serial_no', 'like', "%$filter_no%");
            });
        }


        if (request()->has('description')&& $request->description !=NULL) {
            $description = request('description');
            $datas->where('description', 'like', "%$description%");
        }
       
        // if (request()->has('doc_status')) {
        //     $docStatus = request('doc_status'); 
        //     if ($docStatus == 'transfered') {
        //         $datas->where('ptype', 'transfer');
        //     }else{
        //         $datas->where('doc_status', 'like', "%$docStatus%");
        //     }  
        // }

        if (request()->has('doc_status')) {
            $docStatus = request('doc_status');
        
            if ($docStatus == 'transfered') {
                $datas->where('ptype', 'transfer');
            }
             elseif ($docStatus == 'closed') {
                // Include closed status in the query
                $datas->where('doc_status', 'closed');
            }
            elseif ($docStatus == 'adjustment') {
                // Include closed status in the query
                $datas->where('doc_status', 'adjustment');
            }
            elseif ($docStatus == 'saved') {
                // Include closed status in the query
                $datas->where('doc_status', 'saved');
            }
            elseif ($docStatus == 'posted') {
                // Include closed status in the query
                $datas->where('doc_status', 'posted');
            }
            else {
                $datas->where('doc_status', 'like', "%$docStatus%");
            }
        }

        $datas = $datas->paginate(20);
        $bookValues = accountabilityDetails::whereIn('id', $datas->getCollection()->pluck('id')->filter())
            ->pluck('book_value', 'id');
        //logger($datas);
        $datas->appends([
            'doc_status' => request('doc_status'),
            'header_id' => request('header_id'),
            'description' => request('description'),
            'accountable' => request('accountable')
        ]);

        $contractors = Contractor::select('contractor_id', 'contractor_fname', 'contractor_lname', 'contractor_mname', 'contractor_dept')
            ->orderBy('contractor_lname')
            ->orderBy('contractor_fname')
            ->get();

        return view('par.index',compact('datas','close_data','bookValues','contractors'));

    }   
    
    public function details($par){
        $par_details = parDetails::where('header_id','=',$par)->get();
        $bookValues = accountabilityDetails::whereIn('id', $par_details->pluck('id')->filter())
            ->pluck('book_value', 'id');
        // dd($par_details);
        $par_items = accountabilityDetails::where('header_id','=',$par)->get();
        // dd($par_details, $par_items);
        return view('par.details',compact('par_details','par_items','bookValues'));

    }

    public function items_per_employee(Request $request, $id)
    {
        $sort = $request->input('sort', 'oldest');
        $statusFilter = strtolower($request->input('status', 'open'));

        if (!in_array($sort, ['oldest', 'latest'])) {
            $sort = 'oldest';
        }

        if (!in_array($statusFilter, ['open', 'closed', 'all'])) {
            $statusFilter = 'open';
        }

        $datas = parDetails::where('employee_id', $id)
            ->when($statusFilter === 'open', function ($query) {
                $query->where(function ($query) {
                    $query->whereNull('status')
                        ->orWhereRaw("LOWER(status) <> 'closed'");
                })->where(function ($query) {
                    $query->whereNull('doc_status')
                        ->orWhereRaw("LOWER(doc_status) <> 'closed'");
                });
            })
            ->when($statusFilter === 'closed', function ($query) {
                $query->where(function ($query) {
                    $query->whereRaw("LOWER(status) = 'closed'")
                        ->orWhereRaw("LOWER(doc_status) = 'closed'");
                });
            })
            ->orderBy('document_date', $sort === 'oldest' ? 'asc' : 'desc')
            ->get();

        return view('par.items_per_employee', compact('datas', 'sort', 'statusFilter'));
    }
    
    public function edit($id){

        $items = parDetails::where('header_id',$id)->get();
        $bookValues = accountabilityDetails::whereIn('id', $items->pluck('id')->filter())
            ->pluck('book_value', 'id');
        $par   = accountabilityHeaders::where('id',$id)->first();
        $count_items = accountabilityDetails::where('header_id',$id)->count();
        // dd($par, $count_items);
        return view('par.edit',compact('items','bookValues','par','count_items'));

    }
    
    public function item_delete(Request $req){
        $item = accountabilityDetails::where('id',$req->id)->update([ 
            'added_by' => Auth::user()->domainAccount,
            'closed_reason' => $req->remarks
        ]);

        if($item){

         accountabilityDetails::find($req->id)->delete();
        }
        
        return back()->with('sucess','Item deleted successfully!');
    }

    public function recreate($id){
       
        $items = parDetails::where('header_id',$id)->get();
        $par   = accountabilityHeaders::where('id',$id)->first();

        return view('par.recreate_par',compact('items','par'));

    }
    
    public function create(){
        
        return view('par.add');

    }

    public function store(Request $request)
    {   
        $request->validate([
            'issuance_date' => 'required_if:par_type,new|date',
        ]);

        $new_ref_code = accountabilityHeaders::generateMonthlyRefCode();
        // dd($new_ref_code);
        if(isset($request->emp)){
            $emp = explode(' - ',$request->emp);
        }

        if(isset($request->cont)){
            $emp = explode(' - ',$request->cont);
        }
     
        $data  = $request->all(); 
        
        $items = $data['item_id'];
        $costs = $data['cost'];
        $header_serial_no = $data['header_serial_no'] ?? null;
        $item_serial_no = $data['item_serial_no'] ?? null;
        $book_values = $data['book_value'] ?? [];
        $qty = $data['qty'];
        $today = Carbon::today();
        
        //Checks if all items in added to PAR has serial no
        $serialless_items = Items::listNullSerialNoFromArray($items);
                        
        if($request->par_type == 'new'){
            
            $header = accountabilityHeaders::create([
                'ptype'           => 'new',
                'employee_id'     => $request->dept != '' ? 0 : $emp[0],
                'emp_name'        => $request->dept != '' ? '' : $emp[1],
                'dept_id'         => $request->emp != '' ? 0 : $request->dept,
                'is_dept'         => $request->dept != '' ? '1' : '0',
                'dept'            => $request->emp != '' ? $request->emp_dept : $request->dept,
                'document_date'   => $request->doc_date,
                'issuance_date'   => $request->par_type == 'new' ? $request->issuance_date : null,
                'added_by'        => Auth::user()->domainAccount,
                'doc_status'      => 'saved',
                'p_location'      => $request->location,
                'p_site'          => $request->site,
                'doc_ref'         => $request->doc_ref,
                'isContractor'    => $request->cont != '' ? '1' : '0',
                'po_no'           => $request->po_no,
                'cis_si_no'       => $request->cis_si_no, 
                'serial_no'       => $request->header_serial_no,
                'safety'          => $request->safety,
                'new_ref_code'    => $new_ref_code,
            ]);

            if($header) {
                foreach($items as $key => $i){

                    //If an item does not have a serial no, its serial_no is updated using input from $request 
                    if(in_array($i, $serialless_items)){
                        Items::where('id', $i)
                            ->update([
                                'serial_no' => $item_serial_no[$key]
                            ]);
                    }

                    $items = new accountabilityDetails();
                    $items->header_id = $header->id;
                    $items->item = $i;
                    $items->is_new = 1;
                    $items->status = 'OPEN';
                    $items->qty = $qty[$key];
                    $items->t_cost = $costs[$key];
                    $items->is_lock = 0;
                    $items->added_by = Auth::user()->domainAccount;
                    $items->serial_no = $item_serial_no[$key];
                    $items->book_value = null;
                    $items->save(); 
                }

                return redirect()->route('par/index')->with('success','PAR successfully submitted');
            }
        } else {

            $query = accountabilityHeaders::create([
                'ptype'           => 'transfer',
                'employee_id'     => $request->dept != '' ? 0 : $emp[0],
                'emp_name'        => $request->dept != '' ? '' : $emp[1],
                'dept_id'         => $request->emp != '' ? 0 : $request->dept,
                'is_dept'         => $request->dept != '' ? '1' : '0',
                'dept'            => $request->emp != '' ? $request->emp_dept : $request->dept,
                'document_date'   => $request->doc_date,
                'added_by'        => Auth::user()->domainAccount,
                'doc_status'      => 'saved',
                'safety'          => $request->safety,
                'p_location'      => $request->location,
                'p_site'          => $request->site,
                'doc_ref'        => $request->doc_ref,
                'posted_by'       => Auth::user()->domainAccount,
                'posted_date'     => $today,
                'isContractor'    => $request->cont != '' ? '1' : '0' ,
                'po_no'           => $request->po_no,
                'cis_si_no'       => $request->cis_si_no, 
                'serial_no'       => $request->header_serial_no,
                'new_ref_code' => $new_ref_code
            ]);

            if($query){

                foreach($items as $key => $i){
                  
                    $this->close_transfered_item($qty[$key],$i,$request->refpar);

                    accountabilityDetails::where('item',$i)->where('status','=','OPEN')->update([
                        'status' => 'closed',
                        'closed_date' => $today,
                        'closed_by' => 'manual transfer'
                    ]);
                    
                    //FOR DEBUGGING
                    //If an item does not have a serial no, its serial_no is updated using input from $request 
                    if(in_array($i, $serialless_items)){
                        Items::where('id', $i)
                            ->update([
                                'serial_no' => $item_serial_no[$key]
                            ]);
                    }
                    
                    $items = new accountabilityDetails();
                    $items->header_id = $query->id;
                    $items->item = $i;
                    $items->is_new = 1;
                    $items->status = 'OPEN';
                    $items->qty = $qty[$key];
                    $items->t_cost = $costs[$key];
                    $items->is_lock = 0;
                    $items->serial_no = $item_serial_no[$key];
                    $items->book_value = $book_values[$key] ?? null;
                    $items->save();

                }

                return redirect()->route('par/index')->with('success','Accountability successfully transfered');
            }
        }

    }

    public function update(Request $request){
        
        $request->validate([
            'issuance_date' => 'required_if:par_type,new|date',
        ]);

        $emp   = explode(' - ',$request->emp);
        $data  = $request->all();
        $items = $data['item_id'];
        $costs = $data['cost'];
        $qty = $data['qty'];
        $serial_no = $data['item_serial_no'];
        $book_values = $data['book_value'] ?? [];
        $today = Carbon::today();
        
        $header = accountabilityHeaders::where('id',$request->hid)->update([
            'employee_id'    => $request->dept != '' ? 0 : $emp[0],
            'emp_name'       => $request->dept != '' ? '' : $emp[1],
            'dept_id'        => $emp[0] != '' ? 0 : $request->dept,
            'is_dept'        => $request->dept != '' ? '1' : '0',
            'dept'           => $emp[0] != '' ? $request->emp_dept : $request->dept,
            'document_date'  => $request->doc_date,
            'issuance_date'  => $request->par_type == 'new' ? $request->issuance_date : null,
            'added_by'       => Auth::user()->domainAccount,
            'safety'         => $request->safety,
            'p_location'     => $request->location,
            'p_site'         => $request->site,
            'doc_ref'        => $request->doc_ref,
            'po_no'           => $request->po_no ,
            'cis_si_no'       => $request->cis_si_no, 
            'serial_no'       => null //request->serial_no
        ]);

        if($header){

            foreach($items as $key => $i){ 

                $items = accountabilityDetails::where('item', '=', $i)->where('header_id',$request->hid)->exists();
                
                if($items){

                    accountabilityDetails::where('header_id',$request->hid)->where('item',$i)->update([
                        'qty' => $qty[$key],
                        't_cost' => $costs[$key],
                        'serial_no' => $serial_no[$key],
                        'book_value' => $request->par_type == 'transfer' ? ($book_values[$key] ?? null) : null,
                    ]);

                } else {
                    $items = new accountabilityDetails();
                    $items->header_id = $request->hid;
                    $items->item = $i;
                    $items->is_new = 1;
                    $items->status = 'OPEN';
                    $items->qty = $qty[$key];
                    $items->t_cost = $costs[$key];
                    $items->serial_no = $serial_no[$key] ?? null;
                    $items->book_value = $request->par_type == 'transfer' ? ($book_values[$key] ?? null) : null;
                    $items->save();

                }
            }
        }
        return redirect()->route('par/index')->with('success','Par details successfully updated . . .');
    }

    public function adjustments(Request $request){
        
        $emp   = explode(' - ',$request->emp);
        $data  = $request->all();
        $items = $data['item_id'];
        $costs = $data['cost'];
        $qty = $data['qty'];
        $today = Carbon::today();
        
        $new_ref_code = accountabilityHeaders::generateMonthlyRefCode();

        $header = accountabilityHeaders::create([
            'ptype'           => 'adjustment',
            'bis_header_id'   => $request->hid,
            'employee_id'     => $request->dept != '' ? 0 : $emp[0],
            'emp_name'        => $request->dept != '' ? '' : $emp[1],
            'dept_id'         => $emp[0] != '' ? 0 : $request->dept,
            'is_dept'         => $request->dept != '' ? '1' : '0',
            'dept'            => $emp[0] != '' ? $request->emp_dept : $request->dept,
            'document_date'   => $request->doc_date,
            'added_by'        => Auth::user()->domainAccount,
            'doc_status'      => 'adjustment',
            'safety'          => $request->safety,
            'p_location'      => $request->location,
            'p_site'          => $request->site,
            'doc_ref'         => $request->doc_ref,
            'new_ref_code' => $new_ref_code
        ]);

        if($header){
            foreach($items as $key => $i){
                $items = new accountabilityDetails();
                $items->header_id = $header->id;
                $items->item = $i;
                $items->is_new = 1;
                $items->status = 'OPEN';
                $items->qty = $qty[$key];
                $items->t_cost = $costs[$key];
                $items->is_lock = 0;
                $items->added_by = Auth::user()->domainAccount;
                $items->save();  

                accountabilityDetails::where('header_id',$request->hid)->where('item',$i)->update([
                    'status' => 'closed'
                ]);

            }

        accountabilityHeaders::where('id',$request->hid)->update([
            'doc_status' => 'closed',
            'remarks'    => 'par # '.$request->hid.' adjustment'
        ]);

            return redirect()->route('par/index')->with('success','PAR successfully adjusted');
        }
    }

    public function post(Request $req){
      
        $header = accountabilityHeaders::find($req->pid)->update([
            'posted_by'  => Auth::user()->domainAccount,
            'doc_status' => 'posted',
            'posted_date'=> Carbon::today() 
        ]);

        $file_path = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\';

        if(!file_exists($file_path.$req->pid)) {
            mkdir($file_path.$req->pid, 0775, true);
            $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->pid;

            $this->upload_file($req->pid,$req->file('uploadFile'),$destinationPath);
            
        } else {
            $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->pid;


            $this->upload_file($req->pid,$req->file('uploadFile'),$destinationPath);
        }
        
        if($req->refpar != ''){
            $string = rtrim($req->items,'|');
            
            $items  = explode('|', $req->items);
            foreach($items as $i){
                if($i != ''){
                    $item = explode(':', $i);
                    $this->close_transfered_item($item[0],$item[1],$req->refpar);
                }
            }
        }
         
        return back()->with('success','Selected par posted successfully . . .');

    }

    public function close_transfered_item($qty,$id,$ref){

        $item = accountabilityDetails::where('item',$id)->where('header_id',$ref)->first();
        
        if($item){

            $deduct = ($item->qty - $qty);
            accountabilityDetails::where('item',$id)->where('header_id',$ref)->update([  
                'status' => $deduct == 0 ? 'closed' : 'OPEN',
                'qty' => $deduct,
                'closed_reason' => 'auto-transfer',
                'closed_date' => $deduct == 0 ? Carbon::today() : NULL,
                'closed_by' => Auth::user()->domainAccount
            ]);

            accountabilityDetails::where('item',$id)->where('header_id',$ref)->where('is_lock',1)->update([ 'is_lock' => 0 ]); 

        }
    }

    public function close_par(Request $req){
      
        $header = accountabilityHeaders::find($req->pid)->update([ 
            'doc_status' => 'closed',
            'remarks'    => $req->remarks 
        ]);

        $file_path = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\';

        if(!file_exists($file_path.$req->pid)) {
            mkdir($file_path.$req->pid, 0775, true);
            $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->pid;

            $this->upload_file($req->pid,$req->file('uploadFile'),$destinationPath);
            
        } else {
            $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->pid;

            $this->upload_file($req->pid,$req->file('uploadFile'),$destinationPath);
        }

        if($header){
            accountabilityDetails::where('header_id','=',$req->pid)->update([ 
                'status'   => 'closed',
                'added_by' => Auth::user()->domainAccount
            ]);
        } 

        return back()->with('success','Par cancelled successfully');
    }


    public function print($id){

        $items = parDetails::where('header_id',$id)->get();
       
        $total = 0;
        foreach ($items as $i) {
            $total += $i->t_cost;
        }

        return view('par.print',compact('items','total'));

    }

    // Close Item
    public function close_item(Request $req){
        try{
 
            $file_path = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\';
 
            if(!file_exists($file_path.$req->hid)) {
                mkdir($file_path.$req->hid, 0775, true);
                $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->hid;
 
                $this->upload_file($req->hid,$req->file('uploadFile'),$destinationPath);
               
            } else {
                $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->hid;
 
                $this->upload_file($req->hid,$req->file('uploadFile'),$destinationPath);
            }
        }
        catch (\Throwable $e) {
            logger($e);
        }
 
        $item = accountabilityDetails::where('item',$req->iid)->where('header_id',$req->hid)->first();
        $deduct = ($item->qty - $req->qty);
 
        accountabilityDetails::where('item',$req->iid)->where('header_id',$req->hid)->update([
            'closed_date' => $deduct <= 0 ? Carbon::today() : NULL,
            'closed_by'   => Auth::user()->domainAccount,
            'closed_reason' => 'auto-close',
            'status' => $deduct <= 0 ? 'closed' : 'OPEN',
            'qty' => $deduct <= 0 ? 0 : $deduct,
            'new_condition' => $req->condition
        ]);
       
        return back()->with('success','Accountability successfully closed');
    }

    
    // public function close_item(Request $req){

    //     $item = accountabilityDetails::where('item',$req->iid)->where('header_id',$req->hid)->first();
    //     $deduct = ($item->qty - $req->qty);

    //     accountabilityDetails::where('item',$req->iid)->where('header_id',$req->hid)->update([
    //         'closed_date' => $deduct <= 0 ? Carbon::today() : NULL,
    //         'closed_by'   => Auth::user()->domainAccount,
    //         'closed_reason' => 'auto-close',
    //         'status' => $deduct <= 0 ? 'closed' : 'OPEN',
    //         'qty' => $deduct <= 0 ? 0 : $deduct,
    //         'new_condition' => $req->condition
    //     ]);


    //     $file_path = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\';

    //     if(!file_exists($file_path.$req->hid)) {
    //         mkdir($file_path.$req->hid, 0775, true);
    //         $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->hid;

    //         $this->upload_file($req->hid,$req->file('uploadFile'),$destinationPath);
            
    //     } else {
    //         $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$req->hid;

    //         $this->upload_file($req->hid,$req->file('uploadFile'),$destinationPath);
    //     }
        
    //     return back()->with('success','Accountability successfully closed');
    // }

    public function upload_file($id,$files,$dest){

        $destinationPath = '\\\\ftp\FTP\APP_UPLOADED_FILES\par\\'.$id;
        foreach ($files as $file) {
            $file->move($dest, $file->getClientOriginalName());
        }
    }
//

// Transfer Accountability
    public function auto_transfer_item(Request $req){

        // This project uses an older Laravel version without Request::boolean().
        $isContractor = (string) $req->input('is_contractor', '0') === '1';
        $emp = explode(' - ', (string) $req->emp, 2);
        $contractor = null;

        if ($isContractor) {
            $contractor = Contractor::where('contractor_id', $emp[0] ?? '')->first();
            if (!$contractor) {
                return back()->with('error', 'Please select a valid contractor from the contractor list.');
            }

            $empName = $contractor->contractor_fname.','.$contractor->contractor_mname.' '.$contractor->contractor_lname;
            $empDept = $contractor->contractor_dept;
        } else {
            $empName = $emp[1] ?? null;
            $empDept = $req->emp_dept;
        }

        $lock = accountabilityDetails::where('item', $req->iid)->where('header_id', $req->hid)->first();
        
        if ($lock) {
            $finalQty = $lock->qty - $req->qty;

            $lock->update([
                'is_lock' => 1,
                'status' => $finalQty <= 0 ? 'closed' : 'OPEN',
                'closed_date' => Carbon::today(),
                'closed_by' => 'manual transfer',
                'qty' => $finalQty
            ]);
        }
        
        logger(json_encode($req->all()));

        if ($lock) {
            $new_ref_code = accountabilityHeaders::generateMonthlyRefCode();
            $source_header = accountabilityHeaders::find($req->hid);
            $item_data = accountabilityHeaders::create([
                'ptype' => 'transfer',
                'ref_par' => $req->hid,
                'employee_id' => ($req->dept != '' || $isContractor) ? 0 : ($emp[0] ?? null),
                'emp_name' => $req->dept != '' ? '' : $empName,
                'dept_id' => $emp[0] != '' ? 0 : $req->dept,
                'is_dept' => $req->dept != '' ? '1' : '0',
                'dept' => $empDept,
                'isContractor' => $isContractor ? 1 : 0,
                'document_date' => Carbon::today(),
                'date_transfer' => date('Y-m-d H:i:s'),
                'added_by' => Auth::user()->domainAccount,
                'doc_status' => 'OPEN',
                'reason' => $req->reason,
                'p_location' => $source_header->p_location,
                'p_site' => $source_header->p_site,
                'doc_ref' => $source_header->doc_ref,
                'new_ref_code' => $new_ref_code
            ]);

        

            $transfered = $this->transfer_item($req, $item_data, $req->iid); 
        
        }

        return back()->with('success', 'Accountability transferred successfully');
    }


    // multiple transfer item
    public function multiple_transfer(Request $req){
        //    dd($req->all());
        $emp  = explode(' - ',$req->emp);
        
            $new_ref_code = accountabilityHeaders::generateMonthlyRefCode();
            $source_header = accountabilityHeaders::find($req->hid);
            $item_data = accountabilityHeaders::create([
                'ptype'           => 'transfer',
                'ref_par'         => $req->hid,
                'employee_id'     => $req->dept != '' ? 0 : $emp[0],
                'emp_name'        => $req->dept != '' ? '' : $emp[1],
                'dept_id'         => $emp[0] != '' ? 0 : $req->dept,
                'is_dept'         => $req->dept != '' ? '1' : '0',
                'dept'            => $req->emp_dept,
                'document_date'   => Carbon::today(),
                'date_transfer'   => date('Y-m-d H:i:s'),
                'added_by'        => Auth::user()->domainAccount,
                'doc_status'      => 'OPEN',
                'reason'          => $req->reason,   
                'p_location'      => $source_header->p_location,
                'p_site'          => $source_header->p_site,
                'doc_ref'         => $source_header->doc_ref,
                'new_ref_code' => $new_ref_code
        ]);
        
        foreach($req->item_ids as $key => $ids){

            $lock = accountabilityDetails::where('item', $ids)->where('header_id', $req->hid)->first();
    
            if ($lock) {
                $finalQty = $lock->qty - (int)$req->quantity[$key];
                logger($req->quantity[$key]);
                $lock->update([
                    'is_lock' => 1,
                    'status' => $finalQty <= 0 ? 'closed' : 'OPEN',
                    'closed_date' => Carbon::today(),
                    'closed_by' => 'manual transfer',
                    'qty' => $finalQty
                ]);

                $req['new_condition'] = $req->condition[$key];
                $req['qty'] = $req->quantity[$key];
                $transfered = $this->transfer_item($req,$item_data,$ids);
            }
        }
    
        return back()->with('success','Accountability transfered successfully');
    
    }

    public function transfer_item($r,$i,$iid){
       
        $header = accountabilityDetails::create([
            'header_id'     => $i->id,
            'item'          => $iid,
            'is_new'        => 0,
            'qty'           => $r->qty,
            't_cost'        => $r->cost,
            'status'        => 'OPEN',
            'new_condition' => $r->new_condition,
            'added_by'      => Auth::user()->domainAccount
        ]);
        
        logger(json_encode($header));
    }

    public function transaction_details($id)
    {
    
    $par_details = parDetails::where('header_id','=',$id)->get();
    
    return view('par.transaction_details',compact('par_details'));
    }
    
    public function history($par){
       
        $par_details = parDetails::where('header_id','=',$par)->get();
        $grouped = $par_details->groupBy('header_id');
        $grouped->toArray();
        $sender =  parDetails::where('header_id','=',$par_details[0]['ref_par'])->first();
        
        return view('par.view',compact('par_details', 'sender'));

    }
}

?>
