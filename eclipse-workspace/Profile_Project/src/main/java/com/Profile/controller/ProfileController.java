package com.Profile.controller;

import java.util.List;

import org.springframework.web.bind.annotation.GetMapping;
import org.springframework.web.bind.annotation.PathVariable;
import org.springframework.web.bind.annotation.RequestMapping;
import org.springframework.web.bind.annotation.RestController;

import com.Profile.entity.Profile;
import com.Profile.service.ProfileService;

@RestController
@RequestMapping("/profileproject")
public class ProfileController {

    private final ProfileService service;

    public ProfileController(ProfileService service) {
        this.service = service;
    }

    @GetMapping("/search/name/{name}")
    public List<Profile> searchByName(@PathVariable String name) {

        return service.searchByName(name);
    }
}