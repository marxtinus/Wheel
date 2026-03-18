<?php

namespace App\Http\Controllers;

use App\Models\Participant;
use App\Models\User;
use Illuminate\Http\Request;


class WheelController extends Controller
{

    public function show()
    {

        $participants = Participant::all();

        $propsSegments = $participants->map(function($participant,$key){
            return [
                    'textFillStyle' => $key%2 == 0 ? '#000' : '#fff',
                    'fillStyle' => $key%2 == 0 ? '#dddddd' : '#000',
                    'text' => $participant->name,
                    'id' => $participant->id,
                ];
        });

        return inertia('wheel',[
            'members' => "test",
            'propsSegments' => $propsSegments
        ]);


    }
    public function delete($id)
    {


        $participant = Participant::find($id);
        $participant->delete();
        return redirect()->route('wheel.show');

    }
}
