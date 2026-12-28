@extends('themes.default1.installer.layout.installer')

@section('license')
done
@stop

@section('environment')
done
@stop

@section('database')
done
@stop

@section('locale')
done
@stop

@section('ready')
active
@stop

@section('content')

        <h1 style="text-align: center;">{!! Lang::get('lang.your_helpdesk_is_ready') !!}</h1>
<div class="woocommerce-message woocommerce-tracker">
                <p>{!! Lang::get('lang.all_right_sparky_you_have_made_it') !!}</p>

            </div>


        <div class="setup-next-steps">
            <div class="setup-next-steps-first">
                <h2>{!! Lang::get('lang.next_step') !!}</h2>
                <ul>

                    <li class="setup-product"><a class="button button-primary button-large" href="{!! url('auth/login') !!}" style="float: none; text-align: center; font-size: 18px;    padding: 15px 8px;     line-height: 1;">{!! Lang::get('lang.login_to_faveo') !!}</a>
                    </li>
{{--                @if(\Illuminate\Support\Facades\Event::dispatch('helpdesk.apply.whitelabel'))--}}
{{--         <li class="setup-product"><a class="button button-primary button-large" href="{!! url('auth/login') !!}" style="float: none; text-align: center; font-size: 24px;    padding: 15px;     line-height: 1;">{!! Lang::get('lang.login_to_helpdesk') !!}</a>--}}
{{--                    </li>--}}
{{--        @else--}}

{{--          <li class="setup-product"><a class="button button-primary button-large" href="{!! url('auth/login') !!}" style="float: none; text-align: center; font-size: 24px;    padding: 15px;     line-height: 1;">{!! Lang::get('lang.login_to_faveo') !!}</a>--}}
{{--                    </li>--}}
{{--            @endif--}}

                    

                </ul>
            </div>
            <div class="setup-next-steps-last">
                <h2>{!! Lang::get('lang.learn_more') !!}</h2>
                <ul>
                    <li class="sidekick"><a target="_blank" href="{{ config('foveadesk.depot') }}">Présentation et réglages</a>
                    </li>
                    <li class="sidekick"><a target="_blank" href="{{ config('foveadesk.depot') }}/blob/development/docs/MISE-A-JOUR.md">Mettre à jour FoveaDesk</a>
                    </li>
                    <li class="newsletter"><a target="_blank" href="{{ config('foveadesk.depot') }}/issues">Signaler un problème</a>
                    </li>
                </ul>
            </div>
        </div>
        <p style="clear: both; padding: 24px 0;">Pour recevoir les e-mails, le serveur doit lancer chaque minute la commande <code>php artisan schedule:run</code>.</p>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/2.0.2/jquery.min.js"></script>
    <script src="{{asset("lb-faveo/js/index.js")}}"></script>
  @stop