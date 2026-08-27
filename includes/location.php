<?php
class LocationEngine {
 private array $places=[
 'hamirpur'=>['Hamirpur','Himachal Pradesh','India',31.6862,76.5213],'shimla'=>['Shimla','Himachal Pradesh','India',31.1048,77.1734],
 'kangra'=>['Kangra','Himachal Pradesh','India',32.0998,76.2691],'mandi'=>['Mandi','Himachal Pradesh','India',31.7087,76.9320],
 'solan'=>['Solan','Himachal Pradesh','India',30.9045,77.0967],'kullu'=>['Kullu','Himachal Pradesh','India',31.9579,77.1095],
 'chamba'=>['Chamba','Himachal Pradesh','India',32.5534,76.1258],'una'=>['Una','Himachal Pradesh','India',31.4684,76.2708],
 'bilaspur'=>['Bilaspur','Himachal Pradesh','India',31.3407,76.6875],'sirmaur'=>['Sirmaur','Himachal Pradesh','India',30.5628,77.4702],
 'kinnaur'=>['Kinnaur','Himachal Pradesh','India',31.6510,78.4752],'lahaul'=>['Lahaul and Spiti','Himachal Pradesh','India',32.6190,77.3784],
 'delhi'=>['Delhi','Delhi','India',28.6139,77.2090],'mumbai'=>['Mumbai','Maharashtra','India',19.0760,72.8777],
 'pune'=>['Pune','Maharashtra','India',18.5204,73.8567],'bengaluru'=>['Bengaluru','Karnataka','India',12.9716,77.5946],
 'bangalore'=>['Bengaluru','Karnataka','India',12.9716,77.5946],'chandigarh'=>['Chandigarh','Chandigarh','India',30.7333,76.7794],
 'jaipur'=>['Jaipur','Rajasthan','India',26.9124,75.7873],'lucknow'=>['Lucknow','Uttar Pradesh','India',26.8467,80.9462],
 'kolkata'=>['Kolkata','West Bengal','India',22.5726,88.3639],'chennai'=>['Chennai','Tamil Nadu','India',13.0827,80.2707],
 'hyderabad'=>['Hyderabad','Telangana','India',17.3850,78.4867],'ahmedabad'=>['Ahmedabad','Gujarat','India',23.0225,72.5714],
 'punjab'=>['Punjab','Punjab','India',31.1471,75.3412],'haryana'=>['Haryana','Haryana','India',29.0588,76.0856],
 'himachal pradesh'=>['Himachal Pradesh','Himachal Pradesh','India',31.1048,77.1734],'india'=>['India','','India',20.5937,78.9629]];
 public function infer(string $text):?array{$t=mb_strtolower($text);foreach($this->places as $key=>$p){if(mb_strpos($t,$key)!==false)return ['name'=>$p[0],'region'=>$p[1],'country'=>$p[2],'lat'=>$p[3],'lng'=>$p[4],'source'=>'ai_inferred','confidence'=>.78];}return null;}
}
