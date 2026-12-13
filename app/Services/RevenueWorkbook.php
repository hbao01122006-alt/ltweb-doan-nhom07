<?php
namespace App\Services;

/** Small native XLSX export using PHP's standard Phar ZIP container, no extra Composer dependency. */
class RevenueWorkbook
{
    public function build(array $stats, string $start, string $end): string
    {
        $rows = [
            ['SÓNG & PHỐ HOMESTAY — DOANH THU THEO ĐÊM Ở'],
            ['Khoảng ngày', $start, $end],
            ['Tháng','Số đơn trong tháng','Đêm bán','Đêm khả dụng','Công suất','Doanh thu (VND)','Đêm bán (phòng mở bán)'],
        ];
        foreach($stats['thang'] as $t){
            $rows[] = [$t['thang'],(int)$t['so_don'],(int)$t['dem_ban'],(int)$t['dem_kha_dung'],(float)$t['cong_suat']/100,(int)$t['doanh_thu'],(int)($t['dem_ban_cong_suat']??$t['dem_ban'])];
        }
        $rows[] = ['TỔNG',null,(int)$stats['tong']['dem_ban'],(int)array_sum(array_column($stats['thang'],'dem_kha_dung')),(float)$stats['tong']['cong_suat']/100,(int)$stats['tong']['doanh_thu'],(int)($stats['tong']['dem_ban_cong_suat']??$stats['tong']['dem_ban'])];
        $rows[] = ['Ghi chú: doanh thu đã trừ ưu đãi, không phải tổng tiền thực thu; không gồm đơn chờ cọc và đã hủy.'];
        $rows[] = ['Công suất xét nhóm phòng đang mở bán hiện tại, không tái dựng lịch sử bật/tắt; số đơn theo tháng không cộng thành số đơn duy nhất.'];
        $xml = '';
        $last = count($rows)-2;
        foreach($rows as $i=>$row){
            $number=$i+1; $xml.='<row r="'.$number.'">';
            foreach($row as $j=>$cell){
                if($cell===null) continue;
                $ref=chr(65+$j).$number;
                $style=($number===1||$number===3||$number===$last)?1:0;
                if($j===4&&is_numeric($cell)) $style=$number===$last?4:2;
                if($j===5&&is_numeric($cell)) $style=$number===$last?5:3;
                if(is_int($cell)||is_float($cell)){
                    $xml.='<c r="'.$ref.'" s="'.$style.'"><v>'.json_encode($cell,JSON_PRESERVE_ZERO_FRACTION).'</v></c>';
                }else{
                    $xml.='<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars((string)$cell,ENT_XML1|ENT_QUOTES,'UTF-8').'</t></is></c>';
                }
            }
            $xml.='</row>';
        }
        $prefix='<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $sheet=$prefix.'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols><col min="1" max="1" width="20" customWidth="1"/><col min="2" max="5" width="20" customWidth="1"/><col min="6" max="6" width="25" customWidth="1"/><col min="7" max="7" width="30" customWidth="1"/></cols><sheetData>'.$xml.'</sheetData><mergeCells count="3"><mergeCell ref="A1:G1"/><mergeCell ref="A'.($last+1).':G'.($last+1).'"/><mergeCell ref="A'.($last+2).':G'.($last+2).'"/></mergeCells></worksheet>';
        $styles=$prefix.'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF08796F"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="6"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="10" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="10" fontId="1" fillId="2" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/><xf numFmtId="3" fontId="1" fillId="2" borderId="0" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $entries=[
            '[Content_Types].xml'=>$prefix.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
            '_rels/.rels'=>$prefix.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml'=>$prefix.'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Doanh thu" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels'=>$prefix.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml'=>$styles,'xl/worksheets/sheet1.xml'=>$sheet,
        ];
        $tmp=tempnam(sys_get_temp_dir(),'ltw06_');
        if($tmp===false)throw new \RuntimeException('Không tạo được tệp báo cáo tạm.');
        $zip=$tmp.'.zip';
        try{
            $archive=new \PharData($zip,0,null,\Phar::ZIP);
            foreach($entries as $name=>$data)$archive->addFromString($name,$data);
            unset($archive);
            $bytes=file_get_contents($zip);
            if($bytes===false)throw new \RuntimeException('Không đọc được tệp báo cáo.');
            return $bytes;
        }finally{
            @unlink($tmp);@unlink($zip);
        }
    }
}
