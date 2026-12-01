<?php
/** Byte-aware PHP serialized string rewriting without instantiating objects. */
if (!defined('ABSPATH')) { exit; }
final class GVS_Replace {
    private $map;
    private $s = '';
    private $p = 0;
    public function __construct(array $map) { uksort($map, static function($a,$b){ return strlen($b)<=>strlen($a); }); $this->map=$map; }
    public function value($v, $depth=0) {
        if (!is_string($v) || $v==='' ) return $v;
        $new=strtr($v,$this->map);
        if ($new===$v) return $v;
        if($depth>64)throw new RuntimeException('Serializzazione troppo annidata.');
        if (preg_match('/^(?:[aOsCES]:\d+:|[bidrR]:|N;)/s',ltrim($v))) {
            if(ltrim($v)!==$v)throw new RuntimeException('Serializzazione con spazi iniziali: sostituzione non sicura.');
            $parser=new self($this->map); $parser->s=$v;
            $out=$parser->token($depth);
            if ($parser->p!==strlen($v)) throw new RuntimeException('Dato serializzato non riconosciuto: clonazione interrotta per evitare corruzione.');
            return $out;
        }
        return $new;
    }
    private function take($n) { if($n<0 || $n>strlen($this->s)-$this->p) throw new RuntimeException('Lunghezza serializzata non valida.'); $v=substr($this->s,$this->p,$n); $this->p+=$n; return $v; }
    private function expect($v) { if($this->take(strlen($v))!==$v) throw new RuntimeException('Formato serializzato non supportato.'); return $v; }
    private function number() { $end=strpos($this->s,':',$this->p); if($end===false) throw new RuntimeException('Formato serializzato non valido.'); $v=$this->take($end-$this->p); $this->expect(':'); if(!ctype_digit($v)||strlen($v)>9) throw new RuntimeException('Lunghezza serializzata non valida.'); return (int)$v; }
    private function quoted($n) { $this->expect('"'); $v=$this->take($n); $this->expect('"'); return $v; }
    private function token($depth) {
        if($depth>64) throw new RuntimeException('Serializzazione troppo annidata.');
        $t=$this->take(1); if($t==='N') return 'N'.$this->expect(';'); $this->expect(':');
        if(in_array($t,['b','i','d','r','R'],true)) { $end=strpos($this->s,';',$this->p); if($end===false) throw new RuntimeException('Serializzazione non valida.'); return $t.':'.$this->take($end-$this->p+1); }
        if($t==='s'||$t==='E') { $v=$this->quoted($this->number()); $this->expect(';'); if($t==='s') $v=$this->value($v,$depth+1); elseif(strtr($v,$this->map)!==$v) throw new RuntimeException('Enum serializzato con URL non supportato.'); return $t.':'.strlen($v).':"'.$v.'";'; }
        if($t==='a') { $n=$this->number(); $out='a:'.$n.':'.$this->expect('{'); for($i=0;$i<$n;$i++){ $out.=$this->token($depth+1).$this->token($depth+1); } return $out.$this->expect('}'); }
        if($t==='O'||$t==='C') { $class=$this->quoted($this->number()); $this->expect(':'); $n=$this->number(); $out=$t.':'.strlen($class).':"'.$class.'":'.$n.':'.$this->expect('{'); if($t==='C') { $v=$this->take($n); if(strtr($v,$this->map)!==$v) throw new RuntimeException('Oggetto con serializzazione personalizzata contenente URL: sostituzione non sicura.'); $out.=$v; } else { for($i=0;$i<$n;$i++) $out.=$this->token($depth+1).$this->token($depth+1); } return $out.$this->expect('}'); }
        throw new RuntimeException('Tipo serializzato non supportato.');
    }
}
