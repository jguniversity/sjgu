<html>

<head>
    <title>Absensi {{ $data->id."-".$tok }} | {{ \Carbon\Carbon::parse($data->date)->translatedFormat("l, d F Y"); }}
    </title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css"
        integrity="sha384-ggOyR0iXCbMQv3Xipma34MD+dH/1fQ784/j6cY/iJTQUOhcWr7x9JvoRxT2MZw1T" crossorigin="anonymous">
    <style>
        html {
            margin: 1.5cm;
        }

        .page-break {
            page-break-after: always;
        }

        .header,
        .footer {
            width: 100%;
            text-align: center;
            position: fixed;
        }

        .header {
            position: static;
            width: 100%;
            text-align: center;
            margin-bottom: 10px;
        }
        .footer {
            bottom: -63px;
        }

        .pagenum:before {
            content: counter(page);
        }

        body {
            margin: 0;
            margin-bottom: 25px;
        }


        p {
            margin: 0 5px;
        }

        a {
            margin: 0;
            padding: 0;
        }

        tbody td {
            margin-top: 5px;
            vertical-align: middle;
            word-wrap: break-word;
        }
        table td {
            text-align: left;
        }

        td:nth-child(1) {
            max-width: 120px;
        }

    </style>
</head>

<body style="font-size: 10pt;">
    <div class="footer">
        {{-- Page <span class="pagenum"></span> --}}
        <img src="{{ public_path('assets/img/footer_jgu_2025.png') }}" style="width:117%" alt="">
    </div>
    <table width="100%" border="1px solid"  class="header">
        <thead>
            <tr>
                <td style="text-align:center; vertical-align:middle;" rowspan='6' colspan="2" width="25%">
                    <img src="{{ public_path('assets/img/jgu.png') }}" style="width: 140px;" alt="">
                </td>
                <td valign="top" colspan="2" style="text-align:center;" width="55%">
                    <p><b>Presensi Kehadiran @if($data->type =='E') Acara @elseif($data->type =='M') Rapat @endif<b></p>
                </td>
                <td style="text-align:center; vertical-align:middle;" rowspan='6' width="20%">
                    <p style="margin-bottom: 5px;">FM/JGU/L.007</p>
                    <a href="{{ $link }}"><img src="{{ $qr }}" style="height: 85px;"></a>
                </td>
            </tr>
            <tr>
                <td valign="top" colspan="2" style="text-align:center;">
                    <p><b>{{$data->title}}</b></p>
                </td>
            </tr>
            <tr>
                <td valign="top" width="20%">
                    <p>Hari/Tgl.</p>
                </td>
                <td valign="top" width="35%">
                    <p>{{ \Carbon\Carbon::parse($data->date)->translatedFormat("l, d F Y"); }}</p>
                </td>
            </tr>
            <tr>
                <td valign="top">
                    <p>Tempat</p>
                </td>
                <td valign="top">
                    <p> {{$data->location}}</p>
                </td>
            </tr>
            <tr>
                <td valign="top">
                    <p>Pimpinan @if($data->type =='E') Acara @elseif($data->type =='M') Rapat @endif</p>
                </td>
                <td valign="top">
                    <p> {{$data->host}}</p>
                </td>
            </tr>
            <tr>
                <td valign="top">
                    <p>Peserta @if($data->type =='E') Acara @elseif($data->type =='M') Rapat @endif</p>
                </td>
                <td valign="top">
                    <p> {{$data->participant}}</p>
                </td>
            </tr>
            <tr style="border-left: none !important; border-right: none !important;">
                <td colspan="5"></td>
            </tr>
            <tr style="vertical-align:middle;border-bottom: 3px solid #000 !important;">
                <td style="text-align:center;vertical-align:middle" width="5%">
                    <b>No</b>
                </td>
                <td style="text-align:center;" colspan="2" width="40%">
                    <b>Nama</b>
                </td>
                <td style="text-align:center;" width="35%">
                    <b>Jabatan</b>
                </td>
                <td style="text-align:center;" width="20%">
                    <b>Paraf</b>
                </td>
            </tr>
        </thead>
        <tbody> 
            @php $i = 1; $datamerah = false; @endphp
            @foreach($al->sortBy('user.name') as $d)
            <tr style="vertical-align:middle">
                <td style="text-align:center;padding:0; margin:0; white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;">
                    <p>{{$i++}}</p>
                </td>
                <td colspan="2">
                    @if($d->longitude == null)
                    @php $datamerah = true; @endphp
                    <p>{{($d->user != null ? $d->user->name_with_title : $d->username)}}<i style="color:red;"
                            title="Lokasi">*</i>
                    </p>
                    @else
                    <p>
                        <a style="color:black;" target='_BLANK'
                            href='https://www.google.com/maps?q={{ $d->latitude}},{{$d->longitude}}'>
                            {{($d->user != null ? $d->user->name_with_title : $d->username)}}
                        </a>
                    </p>
                    @endif

                </td>
                <td>
                    <p>{{($d->user != null ? $d->job : "-")}}</p>
                </td>
                <td style="text-align:center;">
                    <p><img src="{!! $d->signature_img !!}" style="height:40px; margin:0px;" /></p>
                </td>
            </tr>
            @endforeach
            @if(count($al2) != 0)
            <tr style="background-color: #333; color:#fff">
                <td colspan="5" style="text-align: center;"><small>Daftar Absensi yang tidak menggunakan email karyawan JGU</small></td>
            </tr>
            @endif
            @foreach($al2->sortBy('user.name_with_title') as $d)
            <tr style="vertical-align:middle">
                <td style="text-align:center;padding:0; margin:0; white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;">
                    <p>{{$i++}}</p>
                </td>
                <td colspan="2">
                    @if($d->longitude == null)
                    @php $datamerah = true; @endphp
                    <p>{{($d->user != null ? $d->user->name_with_title : $d->username)}}<i style="color:red;"
                            title="Lokasi">*</i>
                    </p>
                    @else
                    <p>
                        <a style="color:black;" target='_blank'
                            href='https://www.google.com/maps?q={{ $d->latitude}},{{$d->longitude}}'>
                            {{($d->user != null ? $d->user->name_with_title : $d->username)}}
                        </a>
                    </p>
                    @endif

                </td>
                <td>
                    <p><i>{{($d->user != null ? $d->user->job : "-")}}</i></p>
                </td>
                <td style="text-align:center;">
                    <p><img src="{!! $d->signature_img !!}" style="height:40px; margin:0px;" /></p>
                </td>
            </tr>
            @endforeach

            {{-- @for ($a = 0; $a < 50; $a++)

            <tr style="background-color: #7af42e; color:#fff">
                <td style="text-align:center;padding:0; margin:0; white-space: nowrap;
        text-overflow: ellipsis;
        overflow: hidden;">
                    <p>{{$i++}}</p>
                </td>
                <td colspan="2">
                    xxxx

                </td>
                <td>
                    <p><i>aaaa</i></p>
                </td>
                <td style="text-align:center;">
                    <p><ttd></p>
                </td>
            </tr>
                
            @endfor --}}


        </tbody>
    </table>
    @if($datamerah)
    <small>
        <p style="color:red;font-size:6pt">* Tidak menyertakan titik lokasi Absensi.</p>
    </small>
    @endif
    <br>
    <table width="100%">
        <tr>
            <td width="60%">
            </td>
            <td width="40%">
                Pimpinan @if($data->type == 'E') Acara @elseif($data->type == 'M') Rapat @endif
                <br><br>

                @if(isset($hostAttendance) && $hostAttendance && $hostAttendance->signature_img)
                    <img src="{!! $hostAttendance->signature_img !!}" style="height:50px; margin:0px;" />
                @else
                    <br><br><br>
                @endif

                <br>
                <b>{{ $data->host }}</b>
            </td>
        </tr>
    </table>
    <script type="text/php">
        if (isset($pdf)) {
            $text = "Halaman {PAGE_NUM} dari {PAGE_COUNT}";
            $font = null;
            $size = 8;
            $color = array(255, 0, 0);
            $width = $pdf->get_width();
            $x = $width - 105;
            $y = 785;
            $pdf->page_text($x, $y, $text, $font, $size, $color);
        }
    </script>
</body>

</html>
