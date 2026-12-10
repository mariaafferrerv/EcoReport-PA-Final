<?php
declare(strict_types=1);
function ecoRingContains(float $lat, float $lng, array $ring): bool {
    $inside = false;
    for ($i=0,$j=count($ring)-1;$i<count($ring);$j=$i++) {
        [$xi,$yi]=$ring[$i]; [$xj,$yj]=$ring[$j];
        $cross=($lng-$xi)*($yj-$yi)-($lat-$yi)*($xj-$xi);
        if(abs($cross)<1e-10 && $lng>=min($xi,$xj)-1e-9 && $lng<=max($xi,$xj)+1e-9 && $lat>=min($yi,$yj)-1e-9 && $lat<=max($yi,$yj)+1e-9) return true;
        if((($yi>$lat)!==($yj>$lat)) && $lng<($xj-$xi)*($lat-$yi)/($yj-$yi)+$xi) $inside=!$inside;
    }
    return $inside;
}
function ecoPanamaPolygons(): array {
    static $polygons=null;
    if ($polygons!==null) return $polygons;
    $file=__DIR__.'/../../data/panama.geojson';
    if (!is_readable($file)) throw new RuntimeException('Contorno de Panamá no disponible.');
    $data=json_decode((string)file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    $result=[];
    foreach($data['features']??[] as $feature) {
        $g=$feature['geometry']??[];
        if(($g['type']??'')==='Polygon') $result[]=$g['coordinates'];
        if(($g['type']??'')==='MultiPolygon') foreach($g['coordinates'] as $p) $result[]=$p;
    }
    if(!$result) throw new RuntimeException('Contorno inválido.');
    return $polygons=$result;
}
function ecoInsidePanama(float $lat,float $lng): bool {
    if(!is_finite($lat)||!is_finite($lng)||$lat<7||$lat>9.8||$lng< -83.1||$lng> -77.1) return false;
    foreach(ecoPanamaPolygons() as $p) {
        if(!$p||!ecoRingContains($lat,$lng,$p[0])) continue;
        $hole=false;
        foreach(array_slice($p,1) as $ring) if(ecoRingContains($lat,$lng,$ring)) {$hole=true;break;}
        if(!$hole) return true;
    }
    return false;
}
