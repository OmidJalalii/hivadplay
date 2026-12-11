<?php
use App\Models\{User,ProjectStage};
use App\Services\StageChatService;
use Illuminate\Support\Facades\Broadcast;
Broadcast::channel('stage-chat.{stage}',function(User $u,int $stage){
 $s=ProjectStage::find($stage);return $s&&app(StageChatService::class)->canRead($u,$s);
});
