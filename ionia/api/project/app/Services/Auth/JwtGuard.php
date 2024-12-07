<?
namespace App\Services\Auth;

use App\Helpers\JWT;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Auth\Authenticatable;


class JwtGuard implements Guard
{

    protected $request;
    protected $provider;
    protected $user;

    /**
     * JwtGuard Class Constructor
     *
     * @param  \Illuminate\Contracts\Auth\UserProvider  $provider
     * @param  \Illuminate\Http\Request  $request
     * @return void
     */
    public function __construct(UserProvider $provider, Request $request)
    {
        $this->request = $request;
        $this->provider = $provider;
        $this->user = null;
    }

    /**
     * Determine if the current user is authenticated.
     *
     * @return bool
     */
    public function check()
    {
        // Check for the token in the Authorization header first
        $token = $this->request->bearerToken();
        if (!$token) {
            $cookie = $this->request->headers->get('cookie');
            if ($cookie) {
                $cookieParts = explode(';', $cookie);
                $token = null;
                foreach ($cookieParts as $cookiePart) {
                    list($key, $value) = explode('=', $cookiePart, 2);
                    if (trim($key) == 'auth_token') {
                        $token = trim($value);
                        break;
                    }
                }
            }
        }
        if (JWT::validate($token)) {
            $token_data = JWT::decode($token);
            if (isset($token_data->user)) {
                $user = User::where('user_id', '=', $token_data->user->id)->first();
                if (!$user) {
                    $user_id = User::insertGetId([
                        'user_id' => $token_data->user->id,
                        'email' => $token_data->user->email,
                        'name' => $token_data->user->name,
                        'created_at' => Carbon::now()
                    ]);
                    $user = User::where('id', '=', $user_id)->first();
                }
                if ($user->email != $token_data->user->email || $user->name != $token_data->user->name) {
                    $user->email = $token_data->user->email;
                    $user->name = $token_data->user->name;
                    $user->save();
                }

                $auth = $this->provider->retrieveById($user->id);
                if (!empty($auth)) {
                    $this->setUser($auth);
                }
            }
            return !is_null($this->user());
        }
    }



    /**
     * Determine if the current user is a guest.
     *
     * @return bool
     */
    public function guest()
    {
        return !$this->check();
    }

    /**
     * Get the currently authenticated user.
     *
     * @return \Illuminate\Contracts\Auth\Authenticatable|null
     */
    public function user()
    {
        return $this->user;
    }

    /**
     * Get the ID for the currently authenticated user.
     *
     * @return int|string|null
     */
    public function id()
    {
        return ($this->user()) ? $this->user()->getAuthIdentifier() : null;
    }

    /**
     * Validate a user's credentials.
     *
     * @param  array  $credentials
     * @return bool
     */
    public function validate(array $credentials = [])
    {
        if (empty($credentials['email']) || empty($credentials['password'])) {
            if (!$credentials = $this->getJsonParams()) {
                return false;
            }
        }

        $user = $this->provider->retrieveByCredentials($credentials);

        if (!is_null($user) && $this->provider->validateCredentials($user, $credentials)) {
            $this->setUser($user);
            return true;
        }

        return false;
    }

    /**
     * Determine if the guard has a user instance.
     *
     * @return bool
     */
    public function hasUser()
    {
        return $this->user ? true : false;
    }

    /**
     * Set the current user.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable  $user
     * @return void
     */
    public function setUser(Authenticatable $user)
    {
        $this->user = $user;
        return $this;
    }
}