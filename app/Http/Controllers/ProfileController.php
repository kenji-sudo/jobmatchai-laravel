<?php

namespace App\Http\Controllers;

use App\Models\PortfolioItem;
use App\Rules\PersonName;
use App\Services\PrivateFiles;
use Illuminate\Http\Request;
use Throwable;

/** Account settings, profile photo and portfolio (C# RoleTools/ProfilePhoto/Portfolio controllers). */
class ProfileController extends Controller
{
    public const PORTFOLIO_MAX_ITEMS = 20;

    public function account()
    {
        return view('portal.account', ['u' => $this->me()]);
    }

    public function saveAccount(Request $request)
    {
        $data = $request->validate([
            'FirstName' => ['required', 'string', 'max:100', new PersonName],
            'MiddleName' => ['nullable', 'string', 'max:100', new PersonName],
            'LastName' => ['required', 'string', 'max:100', new PersonName],
        ]);
        $me = $this->me();
        $me->forceFill(['first_name' => trim($data['FirstName']), 'middle_name' => isset($data['MiddleName']) ? trim($data['MiddleName']) : null,
            'last_name' => trim($data['LastName']), 'updated_at' => now()])->save();

        return redirect('/portal/account')->with('Success', 'Account name saved.');
    }

    public function photo(PrivateFiles $files)
    {
        return view('portal.profile-photo', ['hasPhoto' => $files->hasPhoto($this->me()->id)]);
    }

    public function savePhoto(Request $request, PrivateFiles $files)
    {
        try {
            $photo = $request->file('photo');
            if ($photo && $photo->isValid() && $files->savePhoto($this->me()->id, $photo)) {
                return redirect('/portal/profile-photo')->with('Success', 'Profile photo saved.');
            }
            $message = 'Choose a JPEG or PNG photo up to 2 MB.';
        } catch (Throwable) {
            $message = 'The photo could not be saved. Please try again.';
        }

        return redirect('/portal/profile-photo')->withErrors(['photo' => $message]);
    }

    public function photoImage(PrivateFiles $files)
    {
        $photo = $files->readPhoto($this->me()->id);
        abort_if(! $photo, 404);
        [$bytes, $type] = $photo;

        return response($bytes, 200, ['Content-Type' => $type, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function removePhoto(PrivateFiles $files)
    {
        $files->removePhoto($this->me()->id);

        return redirect('/portal/profile-photo');
    }

    public function portfolio()
    {
        return view('portal.portfolio', ['items' => app(\App\Services\Profiles\Portfolio::class)->own($this->me())]);
    }

    public function addPortfolio(Request $request)
    {
        $maxYear = now()->year + 1;
        $data = $request->validate([
            'Title' => ['required', 'string', 'max:120'],
            'ItemType' => ['required', 'in:'.implode(',', PortfolioItem::TYPES)],
            'Description' => ['nullable', 'string', 'max:1000'],
            'LinkUrl' => ['nullable', 'string', 'max:500', 'url:http,https'],
            'Year' => ['nullable', 'integer', 'min:1990', 'max:'.$maxYear],
        ], [
            'Title.required' => 'Title is required.',
            'ItemType.in' => 'Choose a type from the list.',
            'LinkUrl.url' => 'Use an HTTP or HTTPS link, for example https://github.com/you/project.',
            'Year.max' => 'The year cannot be in the future.',
            'Year.min' => 'Enter a valid year.',
        ]);
        $me = $this->me();
        if (PortfolioItem::query()->where('user_id', $me->id)->count() >= self::PORTFOLIO_MAX_ITEMS) {
            return back()->withErrors(['Title' => 'A portfolio holds up to '.self::PORTFOLIO_MAX_ITEMS.' entries. Remove one first.'])->withInput();
        }
        PortfolioItem::create(['user_id' => $me->id, 'title' => trim($data['Title']), 'item_type' => $data['ItemType'],
            'description' => filled($data['Description'] ?? null) ? trim($data['Description']) : null,
            'link_url' => filled($data['LinkUrl'] ?? null) ? trim($data['LinkUrl']) : null,
            'year' => $data['Year'] ?? null, 'created_at' => now()]);

        return redirect('/portal/portfolio')->with('Success', 'Portfolio entry added.');
    }

    public function deletePortfolio(string $id)
    {
        $item = PortfolioItem::query()->where('user_id', $this->me()->id)->find($id);
        if (! $item) {
            return redirect('/portal/portfolio')->with('Error', 'Portfolio entry not found.');
        }
        $item->delete();

        return redirect('/portal/portfolio')->with('Success', 'Portfolio entry removed.');
    }
}
