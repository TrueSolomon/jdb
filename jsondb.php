<?php 

class JSONDB {
    public $source;
    public function __construct($dbfile = false) {
        $this->source = $dbfile;    
        if(!file_exists($this->source)) {
            file_put_contents($this->source, "[]"); 
        }
    }

    private function writeout($records) {
        file_put_contents($this->source, json_encode($records)); 
    }
     private function getcontents() {
        return json_decode(file_get_contents($this->source), true); 
    }

    private function tostr($record) {
        $keep = []; 
        foreach($record as $k=>$v):
            $keep[$k] =((string) $v);
        endforeach;
        return $keep;
    }

    public function equalData($left, $right) {
        foreach(str_split($left) as $ix=>$v):
            if($left[$ix] != $right[$ix])
                return False;
        endforeach;
        return True;
    }

    public function equalRecord($record1, $record2) {
        $result = true;
        foreach($record1 as $key => $v):
            if(count(array_keys($record1)) != count(array_keys($record2)))
                $result = false;
            if(!$this->equalData($record1[$key], $record2[$key]))
                $result = false;
        endforeach;
        return $result;
    }

    public function selectUnique($where) {
        $result = $this->select($where); 
        $keep = []; 
        $add = false;
        foreach($result as $ix=>$row):
            $add= true;
            foreach($keep as $ixk => $ic):
                if($this->equalRecord($row, $ic)) {
                    $add = false;
                    break;
                }
            endforeach;
            if($add)
                array_push($keep, $result[$ix]);
        endforeach;
        return $keep; 
    }

    public function select($where){
        $cnts = $this->getcontents(); 
        $keep = []; 
        foreach($cnts as $ix=>$record):
            if($where($record)):
                array_push($keep, $cnts[$ix]); 
            endif;
        endforeach;
        return $keep; 
    }

    public function castField($record, $col, $type='') {
        // str, int, float, bool
        switch($type):
            case 'int':
                $record[$col] = (int) $record[$col]; break;
            case 'str':
                $record[$col] = (string) $record[$col]; break;
            case 'float':
                $record[$col] = (float) $record[$col]; break;       
            case 'bool':
                $record[$col] = (bool) $record[$col]; break;            
        endswitch;
        return $record;
    }

    public function each($bulk, $treatment) {
        $keep = []; 
        foreach($bulk as $k=>$v):
           $keep[] = $treatment($bulk[$k]);
        endforeach;
        return [...$keep];
    }

    public function update($where, $with_what) {
        $cnts = $this->getcontents(); 
        $keep = []; 
        foreach($cnts as $ix=>$record):
            if($where($record)):
                foreach($with_what as $k=>$v):
                    $cnts[$ix][$k] = $v; 
                endforeach;
                array_push($keep, $this->tostr($cnts[$ix])); 
            endif;
        endforeach;
        $this->writeout($keep); 
        return $keep;
    }

    public function insert($record) {
        $recs = $this->getcontents(); 
        array_push($recs, $this->tostr($record)); 
        $this->writeout($recs);
        return $this->getcontents();
    }

    public function delete($where) {
        $cnts = $this->getcontents(); 
        $keep = []; 
        foreach($cnts as $ix=>$record):
            if(!$where($record)):
                array_push($keep, $cnts[$ix]); 
            endif;
        endforeach;
        $this->writeout($keep); 
        return $keep;
    }

    public function removeDuplicates() {
        $rset = $this->selectUnique(function($row) { return True;}); 
        $this->writeout($rset);
    }

    public function minmax($col) {
        $r = $this->getcontents(); 
        $min = $r[0][$col]; 
        $max = $r[0][$col]; 
        foreach($r as $k=>$v):
            $min = ($min > $v[$col]) ? $v[$col]:$min;
            $max = ($max < $v[$col]) ? $v[$col]:$max;
        endforeach;
        return ['min'=>$min, 'max'=>$max];
    }

    public function min($col) {
        return $this->minmax($col)['min'];
    }

    public function max($col) {
        return $this->minmax($col)['max'];
    }
}

