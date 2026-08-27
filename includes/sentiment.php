<?php
class SentimentEngine {
 private array $positive=['good','great','excellent','best','love','support','success','successful','improve','improved','positive','benefit','beneficial','clean','green','sustainable','progress','innovation','effective','happy','appreciate','welcome','strong','safe','recycle','recycling','responsible','अच्छा','बेहतर','उत्कृष्ट','सफल','समर्थन','स्वच्छ','हरित','सकारात्मक','लाभ','सुधार','achha','accha','badhiya','behtar','shandar'];
 private array $negative=['bad','poor','worst','fail','failed','failure','problem','issue','danger','dangerous','toxic','pollution','illegal','crisis','harm','harmful','angry','concern','concerned','weak','wasteful','negative','unsafe','corrupt','scam','गलत','खराब','विफल','समस्या','खतरा','प्रदूषण','हानिकारक','चिंता','bura','kharab','galat'];
 public function analyze(string $text):array{
  $clean=mb_strtolower(strip_tags($text));$tokens=preg_split('/[^\p{L}\p{N}#@]+/u',$clean,-1,PREG_SPLIT_NO_EMPTY);$pos=$neg=0;
  foreach($tokens as $t){if(in_array($t,$this->positive,true))$pos++;if(in_array($t,$this->negative,true))$neg++;}
  $raw=$pos-$neg;$den=max(1,$pos+$neg);$score=max(-1,min(1,$raw/$den));$label=$score>.15?'positive':($score<-.15?'negative':'neutral');$confidence=min(.98,.55+abs($score)*.4+min(.08,($pos+$neg)*.01));
  return ['label'=>$label,'score'=>round($score,3),'confidence'=>round($confidence,3),'method'=>'Local multilingual lexicon'];
 }
}
