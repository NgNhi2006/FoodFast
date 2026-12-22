<?php
$base=require __DIR__.'/morning-menu.php';
$groups=[
 ['id'=>91001,'tennhom'=>'Bánh mặn','ghichu'=>'Bánh mì và toast với phần nhân mặn.'],
 ['id'=>91002,'tennhom'=>'Bánh bơ','ghichu'=>'Croissant và bánh bơ ngàn lớp.'],
 ['id'=>91003,'tennhom'=>'Đồ uống','ghichu'=>'Cà phê, latte, matcha và trà.'],
 ['id'=>91004,'tennhom'=>'Bánh ngọt','ghichu'=>'Bánh quế, toast ngọt, brownie và cookie.'],
 ['id'=>91005,'tennhom'=>'Bánh kem','ghichu'=>'Các phần bánh kem, cheesecake và tiramisu.'],
 ['id'=>91006,'tennhom'=>'Món nhẹ','ghichu'=>'Quiche, salad, sữa chua và focaccia.'],
];
$meals=$base['meals'];foreach($meals as &$meal)if(in_array($meal['id'],['FF-MORNING-03','FF-MORNING-05']))$meal['group']=91004;unset($meal);
$more=[
 ['Bánh mì gà nướng',91001,45,1,0,'Bánh mì kẹp gà nướng, dưa leo, đồ chua và rau thơm.','1 ổ'],
 ['Toast bơ trứng',91001,49,1,1,'Bánh mì nướng phủ bơ quả, thêm một quả trứng chần trên mặt.','1 phần'],
 ['Croissant hạnh nhân',91002,42,1,2,'Bánh croissant với lớp hạnh nhân lát và đường bột trên mặt.','1 chiếc'],
 ['Croissant chocolate',91002,39,1,3,'Bánh croissant bơ với chocolate phủ ở hai đầu và trên mặt bánh.','1 chiếc'],
 ['Pain au chocolat',91002,38,1,4,'Bánh bơ ngàn lớp hình chữ nhật với chocolate bên trong.','1 chiếc'],
 ['Brownie chocolate',91004,42,1,5,'Miếng brownie chocolate đậm màu, thêm các mảnh chocolate trên mặt.','1 phần'],
 ['Cookie chocolate chip',91004,28,2,0,'Bánh cookie với những miếng chocolate xen trong lớp bánh.','1 chiếc'],
 ['Tiramisu',91005,55,2,1,'Bánh tiramisu gồm các lớp bánh cà phê, kem và bột cacao.','1 phần'],
 ['Cheesecake việt quất',91005,58,2,2,'Bánh phô mai với phần đế bánh và lớp việt quất trên mặt.','1 phần'],
 ['Red velvet',91005,55,2,3,'Các lớp cốt bánh đỏ xen cùng lớp kem phô mai.','1 phần'],
 ['Bánh kem dâu',91005,59,2,4,'Cốt bánh bông lan, lớp kem và dâu tươi xen kẽ.','1 phần'],
 ['Latte nóng',91003,35,2,5,'Cà phê espresso dùng cùng sữa nóng và một lớp bọt sữa.','1 ly'],
 ['Matcha latte',91003,42,3,0,'Matcha dùng cùng sữa và đá, tạo thành các lớp màu xanh và trắng.','1 ly'],
 ['Trà đào',91003,35,3,1,'Trà dùng cùng đá, các lát đào và một nhánh bạc hà.','1 ly'],
 ['Quiche rau củ',91006,48,3,2,'Bánh tart mặn với phần nhân trứng, rau và ớt chuông.','1 phần'],
 ['Salad gà nướng',91006,65,3,3,'Các lát gà nướng dùng cùng xà lách, cà chua và dưa leo.','1 phần'],
 ['Sữa chua granola',91006,45,3,4,'Sữa chua dùng cùng granola, dâu và việt quất.','1 phần'],
 ['Focaccia cà chua',91006,39,3,5,'Miếng bánh focaccia với cà chua và lá hương thảo trên mặt.','1 phần'],
];
foreach($more as $index=>[$name,$group,$price,$set,$tile,$description,$portion])$meals[]=['id'=>sprintf('FF-MORNING-%02d',$index+7),'name'=>$name,'group'=>$group,'price'=>$price,'set'=>$set,'tile'=>$tile,'description'=>$description,'portion'=>$portion];
return ['groups'=>$groups,'meals'=>$meals];
