<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Bot;
use App\Models\Client;
use App\Models\User;
use App\Services\Billing\SubscriptionLifecycle;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * Ajans katmanı kalktı (R1 revizyonu): kayıt olan kullanıcı doğrudan kendi
     * Client'ını ve varsayılan bir Bot'unu birlikte alır, role her zaman 'user'.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'sector' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request) {
            $client = Client::create([
                'company_name' => $request->company_name,
                'website_url' => $request->website_url,
                'sector' => $request->sector,
            ]);

            // K6: kartsız 14 günlük deneme kayıtla başlar.
            app(SubscriptionLifecycle::class)->startTrial($client);

            // role/client_id kasıtlı olarak User::Fillable dışında tutuluyor
            // (bkz. R-Güvenlik denetimi): superadmin'e yükselme veya başka
            // bir client'a bağlanma hiçbir mass-assignment yoluyla mümkün
            // olmasın diye, burada doğrudan alan ataması yapılıyor.
            $user = new User([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);
            $user->client_id = $client->id;
            $user->role = 'user';
            $user->password_set_at = now();
            $user->save();

            // is_active=false: yeni bot'un henüz hiç sorusu yok, e-posta
            // tipi bir soru eklenip akış yayınlanmadan (bkz.
            // Bot::isReadyForActivation) widget'ta hiçbir şey sormayan
            // "aktif" görünen bir bot bırakmayalım.
            $client->bots()->create([
                'name' => $client->company_name.' Bot',
                'public_key' => Str::random(32),
                'is_active' => false,
                'welcome_message' => 'Merhaba! Size özel bir teklif hazırlamak için birkaç soru soracağım.',
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
