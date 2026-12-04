<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Endroid\QrCode\Color\Color;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelLow;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Label\Label;
use Endroid\QrCode\Logo\Logo;
use Endroid\QrCode\RoundBlockSizeMode\RoundBlockSizeModeMargin;
use Endroid\QrCode\Writer\PngWriter;
use Intervention\Image\Facades\Image;
use App\Models\Data;

class QrController extends Controller
{
    public function index(Request $request)
    {
        return view('qr.index');            
    }

    public function qrcode(Request $request)
    {
        $data = route('qrcode')."?data=X";
        if($request->data){
            $data = $request->data;
        }
        $writer = new PngWriter();
        
        // Create QR code
        $qrCode = QrCode::create($data)
            ->setEncoding(new Encoding('UTF-8'))
            ->setErrorCorrectionLevel(new ErrorCorrectionLevelLow())
            ->setSize(350)
            ->setMargin(2)
            ->setRoundBlockSizeMode(new RoundBlockSizeModeMargin())
            ->setForegroundColor(new Color(0, 0, 0))
            ->setBackgroundColor(new Color(255, 255, 255));

        // Create generic logo
        $logo = Logo::create(public_path('/assets/img/logo-jgu-white.png'))->setResizeToWidth(80);       

        if(!$request->data){
            // Create generic label
            $label = Label::create($data)
            ->setTextColor(new Color(255, 0, 0));
            $result = $writer->write($qrCode, $logo, $label);
        } elseif($request->label) {
            $label = Label::create($request->label)
            ->setTextColor(new Color(255, 0, 0));
            $result = $writer->write($qrCode, $logo, $label);
        } else {
            $result = $writer->write($qrCode, $logo);
        }
        
        $dataUri = $result->getDataUri();

        return Image::make($dataUri)->response();
    }

    public function url($id, Request $request)
    {
        $data = Data::where("shortlink", $id)->first();

        if ($data) {

            $sessionKey = 'shortlink_view_' . $data->id;

            $lastVisit = $request->session()->get($sessionKey);

            // Hitung jika belum pernah dikunjungi atau sudah 30 menit
            if (!$lastVisit || now()->diffInMinutes($lastVisit) >= 30) {

                $data->increment('views');

                $request->session()->put($sessionKey, now());
            }

            return redirect()->away($data->url);

        } else {
            abort(404);
        }
    }
}
