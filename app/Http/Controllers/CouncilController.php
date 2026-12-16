<?php
namespace App\Http\Controllers;
use App\Services\CouncilService;
use Illuminate\Http\Request;
class CouncilController {
 public function show(Request $r,int $stage,CouncilService $s){return response()->json($s->view($r->user(),$stage,$r->isMethod('GET')));}
 public function start(Request $r,int $stage,CouncilService $s){$s->start($r->user(),$stage);return $this->show($r,$stage,$s);}
 public function vote(Request $r,int $stage,CouncilService $s){$phase=$r->validate(['phase'=>'sometimes|string|max:30'])['phase']??null;if($r->has('question_id')){$d=$r->validate(['question_id'=>'required|integer|min:1','option_ids'=>'present|array|max:20','option_ids.*'=>'integer|min:1|distinct']);$s->voteQuestion($r->user(),$stage,(int)$d['question_id'],$d['option_ids'],$phase);}else{$d=$r->validate(['option_id'=>'required|integer|min:1']);$s->vote($r->user(),$stage,(int)$d['option_id'],$phase);}$result=$s->view($r->user(),$stage);if(!empty($result['council']['can_chat'])||in_array($result['council']['phase']??null,['discussion1','capital1','discussion2','capital2','locked_discussion'],true))app(\App\Services\StageChatService::class)->notify($stage);return response()->json($result);}
 public function capital(Request $r,int $stage,CouncilService $s){
  $d=$r->validate(['amount'=>'required|integer|min:1|max:1000000000','request_key'=>'required|uuid','confirm'=>'accepted','phase'=>'sometimes|string|max:30']);
  $receipt=$s->request($r->user(),$stage,(int)$d['amount'],$d['request_key'],$d['phase']??null);
  app(\App\Services\StageChatService::class)->notify($stage);
  return response()->json($s->view($r->user(),$stage)+['capital_receipt'=>[
   'amount'=>(int)$receipt->amount,'accepted'=>$receipt->accepted===null?null:(int)$receipt->accepted,
  ]]);
 }
 public function settle(Request $r,int $stage,CouncilService $s){$s->settle($r->user(),$stage);return $this->show($r,$stage,$s);}
 public function finalize(Request $r,int $stage,CouncilService $s){$s->finalize($r->user(),$stage);return $this->show($r,$stage,$s);}
 public function advance(Request $r,int $stage,CouncilService $s){
  $d=$r->validate(['phase'=>'required|string|max:30']);
  $s->advance($r->user(),$stage,$d['phase']);
  $result=$s->view($r->user(),$stage,true);
  app(\App\Services\StageChatService::class)->notify($stage);
  return response()->json($result);
 }
 public function reopen(Request $r,int $stage,CouncilService $s){
  $d=$r->validate(['minutes'=>'required|integer|min:1|max:43200']);
  $s->reopenVote($r->user(),$stage,(int)$d['minutes']);
  app(\App\Services\StageChatService::class)->notify($stage);
  return $this->show($r,$stage,$s);
 }
 public function consensus(Request $r,int $stage,CouncilService $s){
  $d=$r->validate(['phase'=>'required|string|max:30','reason'=>'required|string|max:3000',
   'option_id'=>'nullable|integer|min:1','choices'=>'sometimes|array|max:20',
   'choices.*'=>'required|array|min:1|max:20','choices.*.*'=>'required|integer|min:1']);
  $s->consensus($r->user(),$stage,$d['phase'],trim($d['reason']),$d['choices']??[],isset($d['option_id'])?(int)$d['option_id']:null);
  app(\App\Services\StageChatService::class)->notify($stage);
  return $this->show($r,$stage,$s);
 }
 public function tie(Request $r,int $stage,CouncilService $s){if($r->has('question_id')){$d=$r->validate(['question_id'=>'required|integer|min:1','option_ids'=>'required|array|min:1|max:20','option_ids.*'=>'integer|min:1|distinct','reason'=>'required|string|max:3000']);$s->tieQuestion($r->user(),$stage,(int)$d['question_id'],$d['option_ids'],$d['reason']);}else{$d=$r->validate(['option_id'=>'required|integer|min:1','reason'=>'required|string|max:3000']);$s->tie($r->user(),$stage,(int)$d['option_id'],$d['reason']);}return $this->show($r,$stage,$s);}
}
